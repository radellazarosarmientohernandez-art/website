<?php
/**
 * Interpreta búsquedas en lenguaje natural mediante Groq.
 * La IA devuelve únicamente filtros JSON permitidos; nunca genera SQL.
 */
function interpretarBusquedaConIA(string $consulta, array $config): array
{
    if (!function_exists('curl_init')) {
        throw new RuntimeException('El servidor no tiene habilitada la extensión cURL.');
    }

    $apiKey = trim((string)($config['api_key'] ?? ''));
    $model = trim((string)($config['model'] ?? 'openai/gpt-oss-20b'));
    if ($apiKey === '' || $apiKey === 'PEGA_AQUI_LA_API_KEY') {
        throw new RuntimeException('Falta configurar la clave de Groq en private/groq_config.php.');
    }
    if (!preg_match('/^[a-zA-Z0-9._\/-]+$/', $model)) {
        throw new RuntimeException('El modelo de Groq configurado no es válido.');
    }

    $instrucciones = 'Eres un intérprete de filtros para el catálogo de productos de VentasHLG. ' .
        'Convierte la petición del usuario en criterios de búsqueda. Responde exclusivamente con un objeto JSON válido, sin Markdown ni explicaciones, con estas siete propiedades: ' .
        'termino (cadena), vendedor (cadena), fecha_desde (cadena), fecha_hasta (cadena), precio_min (cadena), precio_max (cadena), orden (cadena). ' .
        'Usa cadenas vacías para filtros no indicados claramente. termino debe contener palabras útiles para buscar en título o descripción, no instrucciones. ' .
        'vendedor solo contiene el nombre o fragmento del vendedor si se menciona. Las fechas usan YYYY-MM-DD y solo se incluyen cuando la fecha o periodo es inequívoco. ' .
        'Los precios son números no negativos escritos como texto, sin símbolos monetarios. Si el usuario pide lo más barato usa precio_asc; lo más caro precio_desc; los más antiguos antiguos; orden alfabético titulo; en otro caso recientes. ' .
        'orden solo puede ser recientes, antiguos, precio_asc, precio_desc o titulo. No inventes productos, vendedores, fechas ni precios. No devuelvas SQL.';

    $payload = [
        'model' => $model,
        'messages' => [
            ['role' => 'system', 'content' => $instrucciones],
            ['role' => 'user', 'content' => $consulta]
        ],
        'response_format' => ['type' => 'json_object'],
        'reasoning_format' => 'hidden',
        'temperature' => 0.1,
        'max_completion_tokens' => 400
    ];

    $ch = curl_init('https://api.groq.com/openai/v1/chat/completions');
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 8,
        CURLOPT_TIMEOUT => 25,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $apiKey
        ],
        CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
    ]);

    $respuesta = curl_exec($ch);
    $errorCurl = curl_error($ch);
    $numeroErrorCurl = (int)curl_errno($ch);
    $codigoHttp = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($respuesta === false) {
        error_log('Groq búsqueda: ' . $errorCurl);
        throw new RuntimeException('Error de conexión cURL (' . $numeroErrorCurl . '): ' . $errorCurl);
    }

    $datos = json_decode($respuesta, true);
    if ($codigoHttp < 200 || $codigoHttp >= 300) {
        $mensajeApi = (string)($datos['error']['message'] ?? '');
        error_log('Groq búsqueda HTTP ' . $codigoHttp . ': ' . substr((string)$respuesta, 0, 1200));
        if ($codigoHttp === 401 || $codigoHttp === 403) {
            throw new RuntimeException('Groq rechazó la clave o el acceso (HTTP ' . $codigoHttp . '). Comprueba la API Key y el acceso al modelo.');
        }
        if ($codigoHttp === 429) {
            throw new RuntimeException('Se alcanzó el límite de solicitudes o cuota de Groq (HTTP 429).');
        }
        throw new RuntimeException('La API de Groq respondió con HTTP ' . $codigoHttp . ($mensajeApi !== '' ? ': ' . $mensajeApi : '.'));
    }

    $textoSalida = (string)($datos['choices'][0]['message']['content'] ?? '');
    if ($textoSalida === '') {
        throw new RuntimeException('Groq no devolvió filtros utilizables.');
    }

    $filtros = json_decode($textoSalida, true);
    if (!is_array($filtros)) {
        throw new RuntimeException('La respuesta de Groq no tenía un formato JSON válido.');
    }

    $limitarTexto = static function ($valor, int $max): string {
        if (!is_string($valor)) return '';
        $valor = trim($valor);
        return function_exists('mb_substr') ? mb_substr($valor, 0, $max, 'UTF-8') : substr($valor, 0, $max);
    };

    $termino = $limitarTexto($filtros['termino'] ?? '', 120);
    $vendedor = $limitarTexto($filtros['vendedor'] ?? '', 50);

    $validarFecha = static function ($fecha): string {
        if (!is_string($fecha) || $fecha === '') return '';
        $obj = DateTime::createFromFormat('!Y-m-d', $fecha);
        return $obj && $obj->format('Y-m-d') === $fecha ? $fecha : '';
    };
    $fechaDesde = $validarFecha($filtros['fecha_desde'] ?? '');
    $fechaHasta = $validarFecha($filtros['fecha_hasta'] ?? '');

    $validarPrecio = static function ($valor): string {
        if (!is_string($valor) || $valor === '' || !is_numeric($valor)) return '';
        $numero = (float)$valor;
        if ($numero < 0 || $numero > 1000000000) return '';
        return number_format($numero, 2, '.', '');
    };
    $precioMin = $validarPrecio($filtros['precio_min'] ?? '');
    $precioMax = $validarPrecio($filtros['precio_max'] ?? '');
    if ($precioMin !== '' && $precioMax !== '' && (float)$precioMin > (float)$precioMax) {
        [$precioMin, $precioMax] = [$precioMax, $precioMin];
    }

    $orden = (string)($filtros['orden'] ?? 'recientes');
    $ordenesPermitidos = ['recientes', 'antiguos', 'precio_asc', 'precio_desc', 'titulo'];
    if (!in_array($orden, $ordenesPermitidos, true)) $orden = 'recientes';

    return [
        'q' => $termino,
        'vendedor' => $vendedor,
        'desde' => $fechaDesde,
        'hasta' => $fechaHasta,
        'precio_min' => $precioMin,
        'precio_max' => $precioMax,
        'orden' => $orden
    ];
}
