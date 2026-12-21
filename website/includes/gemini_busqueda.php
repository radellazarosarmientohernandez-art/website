<?php
/**
 * Interpreta una búsqueda en lenguaje natural y devuelve únicamente filtros permitidos.
 * Gemini nunca genera SQL; la consulta SQL sigue construyéndose y validándose en PHP.
 */
function interpretarBusquedaConIA(string $consulta, array $config): array
{
    if (!function_exists('curl_init')) {
        throw new RuntimeException('El servidor no tiene habilitada la extensión cURL.');
    }

    $apiKey = trim((string)($config['api_key'] ?? ''));
    $model = trim((string)($config['model'] ?? 'gemini-3.5-flash-lite'));
    if ($apiKey === '' || $apiKey === 'PEGA_AQUI_LA_API_KEY') {
        throw new RuntimeException('Falta configurar la clave de Gemini en private/gemini_config.php.');
    }
    if (!preg_match('/^[a-zA-Z0-9._-]+$/', $model)) {
        throw new RuntimeException('El modelo de Gemini configurado no es válido.');
    }

    // Se usan cadenas vacías para los filtros no indicados; así el esquema JSON
    // es sencillo y compatible con la salida estructurada de Gemini.
    $schema = [
        'type' => 'OBJECT',
        'properties' => [
            'termino' => ['type' => 'STRING'],
            'vendedor' => ['type' => 'STRING'],
            'fecha_desde' => ['type' => 'STRING'],
            'fecha_hasta' => ['type' => 'STRING'],
            'precio_min' => ['type' => 'STRING'],
            'precio_max' => ['type' => 'STRING'],
            'orden' => [
                'type' => 'STRING',
                'enum' => ['recientes', 'antiguos', 'precio_asc', 'precio_desc', 'titulo']
            ]
        ],
        'required' => ['termino', 'vendedor', 'fecha_desde', 'fecha_hasta', 'precio_min', 'precio_max', 'orden']
    ];

    $instrucciones = 'Eres un intérprete de filtros para el catálogo de productos de VentasHLG. ' .
        'Convierte la petición del usuario en criterios de búsqueda. No inventes datos. ' .
        'Devuelve cadenas vacías para los filtros no indicados claramente. ' .
        'termino contiene palabras útiles para buscar en título o descripción, sin instrucciones. ' .
        'vendedor contiene el nombre o fragmento del vendedor solo si se menciona. ' .
        'fecha_desde y fecha_hasta deben ser YYYY-MM-DD solo si se indica una fecha o periodo inequívoco. ' .
        'precio_min y precio_max deben ser números no negativos escritos como texto, sin símbolos monetarios. ' .
        'Si pide lo más barato usa precio_asc; lo más caro precio_desc; antiguos antiguos; orden alfabético titulo; en otro caso recientes. ' .
        'No devuelvas explicaciones ni SQL.';

    $payload = [
        'systemInstruction' => [
            'parts' => [['text' => $instrucciones]]
        ],
        'contents' => [[
            'role' => 'user',
            'parts' => [['text' => $consulta]]
        ]],
        'generationConfig' => [
            'responseMimeType' => 'application/json',
            'responseSchema' => $schema,
            'maxOutputTokens' => 300,
            'temperature' => 0.1
        ]
    ];

    $url = 'https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode($model) . ':generateContent';
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 8,
        CURLOPT_TIMEOUT => 25,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'x-goog-api-key: ' . $apiKey
        ],
        CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
    ]);

    $respuesta = curl_exec($ch);
    $errorCurl = curl_error($ch);
    $numeroErrorCurl = (int)curl_errno($ch);
    $codigoHttp = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($respuesta === false) {
        error_log('Gemini búsqueda: ' . $errorCurl);
        throw new RuntimeException('Error de conexión cURL (' . $numeroErrorCurl . '): ' . $errorCurl);
    }

    $datos = json_decode($respuesta, true);
    if ($codigoHttp < 200 || $codigoHttp >= 300) {
        $mensajeApi = (string)($datos['error']['message'] ?? '');
        error_log('Gemini búsqueda HTTP ' . $codigoHttp . ': ' . substr((string)$respuesta, 0, 1200));
        if ($codigoHttp === 403) {
            throw new RuntimeException('Gemini rechazó la solicitud (HTTP 403). Comprueba que el proyecto tenga acceso a la API y a su nivel gratuito.');
        }
        if ($codigoHttp === 429) {
            throw new RuntimeException('Se alcanzó el límite de uso o cuota de Gemini (HTTP 429).');
        }
        throw new RuntimeException('La API de Gemini respondió con HTTP ' . $codigoHttp . ($mensajeApi !== '' ? ': ' . $mensajeApi : '.'));
    }

    $textoSalida = (string)($datos['candidates'][0]['content']['parts'][0]['text'] ?? '');
    if ($textoSalida === '') {
        $motivo = (string)($datos['candidates'][0]['finishReason'] ?? '');
        throw new RuntimeException('Gemini no devolvió filtros utilizables' . ($motivo !== '' ? ' (motivo: ' . $motivo . ')' : '.') );
    }

    $filtros = json_decode($textoSalida, true);
    if (!is_array($filtros)) {
        throw new RuntimeException('La respuesta de Gemini no tenía un formato JSON válido.');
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
