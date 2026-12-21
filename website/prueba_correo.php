<?php
// Página independiente de prueba de correo. No se enlaza desde la navegación del sitio.
session_start();

if (!isset($_SESSION["usuario_id"], $_SESSION["usuario"]) || (($_SESSION["rol"] ?? "") !== "admin")) {
    http_response_code(403);
    exit("Acceso denegado. Inicia sesión con una cuenta de administrador para utilizar esta prueba.");
}

$destinatario = "radellazarosarmientohernandez@gmail.com";
$mensajeEstado = "";
$tipoEstado = "";
$asunto = "";
$mensaje = "";

if (empty($_SESSION["csrf_correo_test"])) {
    $_SESSION["csrf_correo_test"] = bin2hex(random_bytes(32));
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $token = (string)($_POST["csrf_token"] ?? "");
    if (!hash_equals($_SESSION["csrf_correo_test"], $token)) {
        http_response_code(403);
        $mensajeEstado = "La sesión del formulario ha caducado. Recarga la página e inténtalo de nuevo.";
        $tipoEstado = "error";
    } elseif (isset($_SESSION["ultimo_envio_correo_test"]) && time() - (int)$_SESSION["ultimo_envio_correo_test"] < 30) {
        $mensajeEstado = "Espera 30 segundos antes de realizar otro envío.";
        $tipoEstado = "error";
    } else {
        $asunto = trim((string)($_POST["asunto"] ?? ""));
        $mensaje = trim((string)($_POST["mensaje"] ?? ""));

        if ($asunto === "" || $mensaje === "") {
            $mensajeEstado = "Debes escribir el asunto y el contenido del correo.";
            $tipoEstado = "error";
        } elseif (strlen($asunto) > 150 || strlen($mensaje) > 10000) {
            $mensajeEstado = "El asunto no puede superar 150 caracteres y el mensaje 10 000.";
            $tipoEstado = "error";
        } elseif (preg_match('/[\\r\\n]/', $asunto)) {
            $mensajeEstado = "El asunto contiene caracteres no permitidos.";
            $tipoEstado = "error";
        } else {
            $configPath = dirname(__DIR__) . "/smtp_config.php";
            $mailerPath = __DIR__ . "/includes/PHPMailer/src/";

            if (!is_file($configPath) || !is_readable($configPath)) {
                $mensajeEstado = "Falta el archivo privado de configuración SMTP. Consulta las instrucciones de instalación.";
                $tipoEstado = "error";
            } elseif (!is_file($mailerPath . "PHPMailer.php") || !is_file($mailerPath . "SMTP.php") || !is_file($mailerPath . "Exception.php")) {
                $mensajeEstado = "No se encuentra la biblioteca PHPMailer. Vuelve a subir los archivos del sitio.";
                $tipoEstado = "error";
            } else {
                try {
                    $smtpConfig = require $configPath;
                    if (!is_array($smtpConfig) || empty($smtpConfig["username"]) || empty($smtpConfig["password"])) {
                        throw new RuntimeException("La configuración SMTP está incompleta.");
                    }

                    require_once $mailerPath . "Exception.php";
                    require_once $mailerPath . "PHPMailer.php";
                    require_once $mailerPath . "SMTP.php";

                    $correo = new \\PHPMailer\\PHPMailer\\PHPMailer(true);
                    $correo->isSMTP();
                    $correo->Host = "smtp.gmail.com";
                    $correo->SMTPAuth = true;
                    $correo->Username = (string)$smtpConfig["username"];
                    $correo->Password = (string)$smtpConfig["password"];
                    $correo->SMTPSecure = \\PHPMailer\\PHPMailer\\PHPMailer::ENCRYPTION_STARTTLS;
                    $correo->Port = 587;
                    $correo->CharSet = "UTF-8";
                    $correo->Timeout = 20;
                    $correo->SMTPDebug = 0;
                    $correo->setFrom($correo->Username, "Galantis Shop");
                    $correo->addAddress($destinatario);
                    $correo->addReplyTo($correo->Username, "Galantis Shop");
                    $correo->Subject = $asunto;
                    $correo->Body = $mensaje;
                    $correo->isHTML(false);
                    $correo->send();

                    $_SESSION["ultimo_envio_correo_test"] = time();
                    $mensajeEstado = "Gmail aceptó el envío mediante SMTP. Comprueba la bandeja de entrada y la carpeta de spam.";
                    $tipoEstado = "exito";
                    $asunto = "";
                    $mensaje = "";
                } catch (Throwable $e) {
                    error_log("Prueba SMTP Galantis Shop: " . $e->getMessage());
                    if (isset($correo) && $correo instanceof \\PHPMailer\\PHPMailer\\PHPMailer) {
                        error_log("Detalle PHPMailer: " . $correo->ErrorInfo);
                    }
                    $mensajeEstado = "No se pudo enviar el correo mediante Gmail SMTP. Revisa el archivo de configuración, la contraseña de aplicación y el registro de errores PHP.";
                    $tipoEstado = "error";
                }
            }
        }
    }
}

function hCorreoTest($valor) {
    return htmlspecialchars((string)$valor, ENT_QUOTES, "UTF-8");
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Prueba de correo - Galantis Shop</title>
<style>
*{box-sizing:border-box}
body{margin:0;padding:32px 16px;background:#eaf2fc;color:#24364b;font-family:Arial,Helvetica,sans-serif}
main{max-width:680px;margin:36px auto;background:#fff;border:1px solid #d7e3f2;border-radius:16px;padding:30px;box-shadow:0 12px 35px rgba(35,70,110,.09)}
h1{margin:0 0 8px;color:#245b91;font-size:27px}
.intro{margin:0 0 24px;color:#65758a;line-height:1.55}
label{display:block;margin:18px 0 7px;font-weight:600}
input,textarea{width:100%;padding:13px 14px;border:1px solid #cbd8e7;border-radius:9px;font:inherit;color:#24364b;background:#fbfdff}
textarea{min-height:190px;resize:vertical}
input:focus,textarea:focus{outline:2px solid #8db9e7;border-color:#397db8}
button{margin-top:20px;padding:13px 22px;border:0;border-radius:9px;background:#286da8;color:#fff;font-size:16px;font-weight:600;cursor:pointer}
button:hover{background:#205b90}
.destino{padding:12px 14px;background:#f1f6fc;border-radius:8px;overflow-wrap:anywhere}
.estado{margin:18px 0;padding:14px 16px;border-radius:9px;line-height:1.5}
.estado.exito{background:#e9f7ef;color:#17623a;border:1px solid #b9e3c9}
.estado.error{background:#fff0ef;color:#96352e;border:1px solid #f0c4c0}
.nota{margin:22px 0 0;color:#738196;font-size:13px;line-height:1.5}
@media(max-width:520px){main{padding:22px 18px;margin:12px auto}h1{font-size:23px}}
</style>
</head>
<body>
<main>
<h1>Prueba de envío de correo</h1>
<p class="intro">Página independiente de diagnóstico de Galantis Shop. No aparece en los menús del sitio.</p>
<p><strong>Destinatario fijo</strong></p>
<div class="destino"><?= hCorreoTest($destinatario) ?></div>

<?php if ($mensajeEstado !== ""): ?>
<div class="estado <?= hCorreoTest($tipoEstado) ?>" role="status"><?= hCorreoTest($mensajeEstado) ?></div>
<?php endif; ?>

<form method="post" action="">
<input type="hidden" name="csrf_token" value="<?= hCorreoTest($_SESSION["csrf_correo_test"]) ?>">
<label for="asunto">Asunto</label>
<input id="asunto" name="asunto" type="text" maxlength="150" required value="<?= hCorreoTest($asunto) ?>" placeholder="Prueba de correo desde Galantis Shop">
<label for="mensaje">Contenido del correo</label>
<textarea id="mensaje" name="mensaje" maxlength="10000" required placeholder="Escribe aquí el mensaje que deseas enviarte..."><?= hCorreoTest($mensaje) ?></textarea>
<button type="submit">Enviar correo de prueba</button>
</form>

<p class="nota">Acceso exclusivo para administradores con sesión iniciada. Se limita el envío a un intento cada 30 segundos. El envío se realiza mediante Gmail SMTP cifrado (STARTTLS). Las credenciales se guardan fuera de la carpeta pública del sitio.</p>
</main>
</body>
</html>
