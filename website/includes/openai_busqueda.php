<?php
/**
 * Convierte una consulta en lenguaje natural en filtros permitidos del catálogo.
 * La IA nunca genera SQL: únicamente devuelve criterios JSON validados.
 */
function interpretarBusquedaConIA(string $consulta, array $config): array
{
    if (!function_exists('curl_init')) {
        throw new RuntimeException('El servidor no tiene habilitada la extensión cURL.');
    }

    $apiKey = trim((string)($config['api_key'] ?? ''));
    $model = trim((string)($config['model'] ?? 'gpt-4o-mini'));
    if ($apiKey === '' || $apiKey === 'PEGA_AQUI_LA_API_KEY') {
        throw new RuntimeException('Falta configurar la clave de OpenAI en private/openai_config.php.');
    }

    $nullableString = ['anyOf' => [['type' => 'string'], ['type' => 'null']]];
    $nullableNumber = ['anyOf' => [['type' => 'number'], ['type' => 'null']]];
    $schema = [
        'type' => 'object',
        'additionalProperties' => false,
        'properties' => [
            'termino' => ['type' => 'string'],
            'vendedor' => $nullableString,
            'fecha_desde' => $nullableString,
            'fecha_hasta' => $nullableString,
            'precio_min' => $nullableNumber,
            'precio_max' => $nullableNumber,
            'orden' => [
                'type' => 'string',
                'enum' => ['recientes', 'antiguos', 'precio_asc', 'precio_desc', 'titulo']
            ]
        ],
        'required' => ['termino', 'vendedor', 'fecha_desde', 'fecha_hasta', 'precio_min', 'precio_max', 'orden']
    ];

    $payload = [
        'model' => $model,
        'instructions' => 'Eres un intérprete de filtros para un catálogo de productos. Convierte la petición del usuario en criterios de búsqueda. No inventes datos: usa null cuando un filtro no esté indicado con claridad. termino debe contener palabras útiles para buscar en título o descripción, sin frases de instrucciones. vendedor solo debe contener el nombre o fragmento del vendedor si se menciona. Las fechas deben ser YYYY-MM-DD y solo debes devolverlas cuando el usuario indique una fecha o periodo inequívoco. Los precios deben ser números no negativos. Si el usuario pide lo más barato ordena precio_asc; si pide lo más caro ordena precio_desc; si pide antiguos ordena antiguos; si pide orden alfabético ordena titulo; en otro caso recientes. No devuelvas explicaciones.',
        'input' => $consulta,
        'text' => [
            'format' => [
                'type' => 'json_schema',
                'name' => 'filtros_catalogo',
                'strict' => true,
                'schema' => $schema
            ]
        ],
        'max_output_tokens' => 300
    ];

    $ch = curl_init('https://api.openai.com/v1/responses');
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
        error_log('OpenAI búsqueda: ' . $errorCurl);
        throw new RuntimeException('Error de conexión cURL (' . $numeroErrorCurl . '): ' . $errorCurl);
    }

    $datos = json_decode($respuesta, true);
    if ($codigoHttp < 200 || $codigoHttp >= 300) {
        error_log('OpenAI búsqueda HTTP ' . $codigoHttp . ': ' . substr((string)$respuesta, 0, 1200));
        throw new RuntimeException('La API de OpenAI respondió con HTTP ' . $codigoHttp . '.');
    }

    $textoSalida = '';
    foreach (($datos['output'] ?? []) as $elemento) {
        if (($elemento['type'] ?? '') !== 'message') {
            continue;
        }
        foreach (($elemento['content'] ?? []) as $contenido) {
            if (($contenido['type'] ?? '') === 'output_text') {
                $textoSalida = (string)($contenido['text'] ?? '');
                break 2;
            }
            if (($contenido['type'] ?? '') === 'refusal') {
                throw new RuntimeException('La búsqueda inteligente no pudo procesar esa petición.');
            }
        }
    }

    $filtros = json_decode($textoSalida, true);
    if (!is_array($filtros)) {
        throw new RuntimeException('La respuesta de búsqueda inteligente no tenía un formato válido.');
    }

    $termino = trim((string)($filtros['termino'] ?? ''));
    $vendedor = isset($filtros['vendedor']) ? trim((string)$filtros['vendedor']) : '';
    $fechaDesde = $filtros['fecha_desde'] ?? null;
    $fechaHasta = $filtros['fecha_hasta'] ?? null;
    $precioMin = $filtros['precio_min'] ?? null;
    $precioMax = $filtros['precio_max'] ?? null;
    $orden = (string)($filtros['orden'] ?? 'recientes');

    $validarFecha = static function ($fecha): ?string {
        if (!is_string($fecha) || $fecha === '') return null;
        $obj = DateTime::createFromFormat('!Y-m-d', $fecha);
        return $obj && $obj->format('Y-m-d') === $fecha ? $fecha : null;
    };
    $fechaDesde = $validarFecha($fechaDesde);
    $fechaHasta = $validarFecha($fechaHasta);

    $validarPrecio = static function ($valor): ?string {
        if (!is_numeric($valor) || (float)$valor < 0 || (float)$valor > 1000000000) return null;
        return number_format((float)$valor, 2, '.', '');
    };
    $precioMin = $validarPrecio($precioMin);
    $precioMax = $validarPrecio($precioMax);
    if ($precioMin !== null && $precioMax !== null && (float)$precioMin > (float)$precioMax) {
        [$precioMin, $precioMax] = [$precioMax, $precioMin];
    }

    $ordenesPermitidos = ['recientes', 'antiguos', 'precio_asc', 'precio_desc', 'titulo'];
    if (!in_array($orden, $ordenesPermitidos, true)) $orden = 'recientes';

    return [
        'q' => function_exists('mb_substr') ? mb_substr($termino, 0, 120, 'UTF-8') : substr($termino, 0, 120),
        'vendedor' => function_exists('mb_substr') ? mb_substr($vendedor, 0, 50, 'UTF-8') : substr($vendedor, 0, 50),
        'desde' => $fechaDesde ?? '',
        'hasta' => $fechaHasta ?? '',
        'precio_min' => $precioMin ?? '',
        'precio_max' => $precioMax ?? '',
        'orden' => $orden
    ];
}
