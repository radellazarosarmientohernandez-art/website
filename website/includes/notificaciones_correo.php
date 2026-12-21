<?php
/**
 * Envía avisos administrativos mediante la cuenta SMTP privada.
 * Los errores de correo se registran, pero nunca cancelan la operación principal.
 */
function notificarAdministrador($asunto, array $detalles) {
    try {
        $configPath = dirname(__DIR__) . "/private/smtp_config.php";
        if (!is_file($configPath)) {
            throw new RuntimeException("No se encontró la configuración SMTP privada.");
        }
        $smtpConfig = require $configPath;
        if (!is_array($smtpConfig) || empty($smtpConfig["username"]) || empty($smtpConfig["password"])) {
            throw new RuntimeException("La configuración SMTP está incompleta.");
        }

        require_once __DIR__ . "/PHPMailer/src/Exception.php";
        require_once __DIR__ . "/PHPMailer/src/PHPMailer.php";
        require_once __DIR__ . "/PHPMailer/src/SMTP.php";

        $correo = new \\PHPMailer\\PHPMailer\\PHPMailer(true);
        $correo->isSMTP();
        $correo->Host = "smtp.gmail.com";
        $correo->SMTPAuth = true;
        $correo->Username = $smtpConfig["username"];
        $correo->Password = $smtpConfig["password"];
        $correo->SMTPSecure = \\PHPMailer\\PHPMailer\\PHPMailer::ENCRYPTION_STARTTLS;
        $correo->Port = 587;
        $correo->CharSet = "UTF-8";
        $correo->setFrom($smtpConfig["username"], "Galantis Shop");
        $correo->addAddress($smtpConfig["username"]);
        $correo->isHTML(true);
        $correo->Subject = $asunto;

        $filasHtml = "";
        $filasTexto = "";
        foreach ($detalles as $etiqueta => $valor) {
            if ($valor === null || $valor === "") continue;
            $valor = (string)$valor;
            $filasHtml .= "<tr><th style='text-align:left;padding:7px;border-bottom:1px solid #ddd'>" .
                htmlspecialchars((string)$etiqueta, ENT_QUOTES, "UTF-8") .
                "</th><td style='padding:7px;border-bottom:1px solid #ddd'>" .
                nl2br(htmlspecialchars($valor, ENT_QUOTES, "UTF-8")) . "</td></tr>";
            $filasTexto .= $etiqueta . ": " . $valor . "\n";
        }
        $correo->Body = "<div style='font-family:Arial,sans-serif;color:#243447'><h2>" .
            htmlspecialchars($asunto, ENT_QUOTES, "UTF-8") .
            "</h2><p>Se ha registrado el siguiente evento en Galantis Shop:</p><table style='border-collapse:collapse'>" .
            $filasHtml . "</table></div>";
        $correo->AltBody = "Galantis Shop\n\n" . $asunto . "\n\n" . $filasTexto;
        $correo->send();
        return true;
    } catch (Throwable $e) {
        error_log("Galantis Shop: no se pudo enviar el aviso administrativo: " . $e->getMessage());
        return false;
    }
}
