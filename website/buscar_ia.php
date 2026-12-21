<?php
session_start();
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

function volverCatalogo(array $parametros = []): void
{
    header('Location: index.php' . ($parametros ? '?' . http_build_query($parametros) : ''));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Método no permitido.');
}

$tokenSesion = (string)($_SESSION['csrf_token'] ?? '');
$tokenFormulario = (string)($_POST['csrf_token'] ?? '');
if ($tokenSesion === '' || !hash_equals($tokenSesion, $tokenFormulario)) {
    http_response_code(403);
    exit('Formulario caducado. Recarga el catálogo e inténtalo de nuevo.');
}

$consulta = trim((string)($_POST['consulta_ia'] ?? ''));
$longitud = function_exists('mb_strlen') ? mb_strlen($consulta, 'UTF-8') : strlen($consulta);
if ($consulta === '' || $longitud > 500) {
    $_SESSION['busqueda_ia_mensaje'] = 'Escribe una búsqueda de hasta 500 caracteres.';
    volverCatalogo();
}

// Límite básico por sesión para proteger el consumo de la API.
$ahora = time();
$historial = array_values(array_filter(
    (array)($_SESSION['busquedas_ia_timestamps'] ?? []),
    static fn($marca) => is_int($marca) && $marca > $ahora - 600
));
if (count($historial) >= 8) {
    $_SESSION['busqueda_ia_mensaje'] = 'Has alcanzado el límite temporal de búsquedas inteligentes. Puedes continuar usando los filtros tradicionales.';
    volverCatalogo(['q' => $consulta]);
}
$historial[] = $ahora;
$_SESSION['busquedas_ia_timestamps'] = $historial;

$configPath = __DIR__ . '/private/openai_config.php';
if (!is_file($configPath)) {
    $_SESSION['busqueda_ia_mensaje'] = 'La búsqueda inteligente todavía no está configurada. Puedes utilizar la búsqueda tradicional.';
    volverCatalogo(['q' => $consulta, 'ia_fallback' => 1]);
}

try {
    $config = require $configPath;
    if (!is_array($config)) throw new RuntimeException('Configuración de OpenAI no válida.');
    require_once __DIR__ . '/includes/openai_busqueda.php';
    $filtros = interpretarBusquedaConIA($consulta, $config);
    $_SESSION['busqueda_ia_mensaje'] = 'Búsqueda interpretada con IA. Puedes ajustar los filtros desde «Buscar y filtrar».';
    volverCatalogo(array_filter($filtros, static fn($v) => $v !== ''));
} catch (Throwable $e) {
    error_log('Búsqueda IA: ' . $e->getMessage());
    $mensajeFallback = 'No se pudo utilizar la IA; se aplicó la búsqueda tradicional con tus palabras.';
    // El detalle técnico solo se muestra a administradores para facilitar el diagnóstico sin exponerlo a visitantes.
    if (($_SESSION['rol'] ?? '') === 'admin') {
        $detalle = trim((string)$e->getMessage());
        if ($detalle !== '') $mensajeFallback .= ' Detalle técnico: ' . $detalle;
    }
    $_SESSION['busqueda_ia_mensaje'] = $mensajeFallback;
    volverCatalogo(['q' => $consulta, 'ia_fallback' => 1]);
}
