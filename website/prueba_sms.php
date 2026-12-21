<?php
// Página independiente para probar Firebase Phone Authentication con un número ficticio.
// Solo accesible para administradores de Galantis Shop.
session_start();

if (!isset($_SESSION["usuario_id"], $_SESSION["usuario"]) || (($_SESSION["rol"] ?? "") !== "admin")) {
    http_response_code(403);
    exit("Acceso denegado. Inicia sesión con una cuenta de administrador para utilizar esta prueba.");
}

$configPath = __DIR__ . "/private/firebase_config.php";
$firebaseConfig = null;
$configError = "";

if (!is_file($configPath) || !is_readable($configPath)) {
    $configError = "Falta private/firebase_config.php. Consulta private/README.txt para instalarlo.";
} else {
    try {
        $firebaseConfig = require $configPath;
        $requiredKeys = ["apiKey", "authDomain", "projectId", "appId"];
        if (!is_array($firebaseConfig)) {
            throw new RuntimeException("El archivo de configuración no devuelve un arreglo.");
        }
        foreach ($requiredKeys as $key) {
            if (empty($firebaseConfig[$key]) || str_starts_with((string)$firebaseConfig[$key], "PEGA_AQUI_")) {
                throw new RuntimeException("Falta completar el campo " . $key . " en firebase_config.php.");
            }
        }
    } catch (Throwable $e) {
        error_log("Prueba Firebase SMS Galantis Shop: " . $e->getMessage());
        $configError = "La configuración de Firebase está incompleta o no es válida. Revisa private/firebase_config.php.";
        $firebaseConfig = null;
    }
}

function hSmsTest($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Prueba de SMS - Galantis Shop</title>
<style>
*{box-sizing:border-box}
body{margin:0;padding:32px 16px;background:#eaf2fc;color:#24364b;font-family:Arial,Helvetica,sans-serif}
main{max-width:680px;margin:36px auto;background:#fff;border:1px solid #d7e3f2;border-radius:16px;padding:30px;box-shadow:0 12px 35px rgba(35,70,110,.09)}
h1{margin:0 0 8px;color:#245b91;font-size:27px}
.intro{margin:0 0 22px;color:#65758a;line-height:1.55}
label{display:block;margin:18px 0 7px;font-weight:600}
input{width:100%;padding:13px 14px;border:1px solid #cbd8e7;border-radius:9px;font:inherit;color:#24364b;background:#fbfdff}
input:focus{outline:2px solid #8db9e7;border-color:#397db8}
button{margin:16px 8px 0 0;padding:12px 19px;border:0;border-radius:9px;background:#286da8;color:#fff;font-size:15px;cursor:pointer}
button:hover{background:#205b90}
button:disabled{opacity:.55;cursor:not-allowed}
.nota{padding:13px 15px;background:#f1f6fc;border:1px solid #dce8f5;border-radius:9px;line-height:1.5}
.estado{display:none;margin:18px 0;padding:14px 16px;border-radius:9px;line-height:1.5;overflow-wrap:anywhere}
.estado.visible{display:block}
.estado.exito{background:#e9f7ef;color:#17623a;border:1px solid #b9e3c9}
.estado.error{background:#fff0ef;color:#96352e;border:1px solid #f0c4c0}
#codigo-panel{display:none;margin-top:12px}
#codigo-panel.visible{display:block}
#recaptcha-container{margin-top:16px}
.nota-final{margin:22px 0 0;color:#738196;font-size:13px;line-height:1.5}
@media(max-width:520px){main{padding:22px 18px;margin:12px auto}h1{font-size:23px}}
</style>
</head>
<body>
<main>
<h1>Prueba de verificación SMS</h1>
<p class="intro">Página independiente para comprobar Firebase Authentication con un número telefónico ficticio. No envía SMS reales ni crea cuentas de Galantis Shop.</p>

<?php if ($configError !== ""): ?>
<div class="estado visible error"><?= hSmsTest($configError) ?></div>
<?php else: ?>
<div class="nota">
<strong>Modo de prueba de Firebase</strong><br>
Número ficticio autorizado: <strong>+15555550101</strong><br>
Código de prueba configurado: <strong>123456</strong><br>
No introduzcas aquí un número telefónico real. Esta página desactiva la comprobación reCAPTCHA únicamente para permitir la prueba con el número ficticio.
</div>

<div id="estado" class="estado" role="status" aria-live="polite"></div>

<label for="telefono">Número telefónico ficticio</label>
<input id="telefono" type="tel" value="+15555550101" readonly>
<div id="recaptcha-container"></div>
<button id="enviar" type="button">Iniciar prueba de verificación</button>

<div id="codigo-panel">
  <label for="codigo">Código de verificación</label>
  <input id="codigo" type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="6" placeholder="Introduce 123456">
  <button id="verificar" type="button">Verificar código</button>
</div>
<?php endif; ?>

<p class="nota-final">Acceso exclusivo para administradores. Esta página utiliza exclusivamente el número ficticio configurado en Firebase. La opción de omitir la verificación de la aplicación es solo para pruebas y nunca debe trasladarse a producción.</p>
</main>

<?php if ($firebaseConfig !== null): ?>
<script src="https://www.gstatic.com/firebasejs/10.12.2/firebase-app-compat.js"></script>
<script src="https://www.gstatic.com/firebasejs/10.12.2/firebase-auth-compat.js"></script>
<script>
(() => {
  "use strict";

  const firebaseConfig = <?= json_encode($firebaseConfig, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
  const numeroPrueba = "+15555550101";
  const codigoPrueba = "123456";

  const estado = document.getElementById("estado");
  const botonEnviar = document.getElementById("enviar");
  const botonVerificar = document.getElementById("verificar");
  const campoCodigo = document.getElementById("codigo");
  const panelCodigo = document.getElementById("codigo-panel");

  let confirmationResult = null;
  let recaptchaVerifier = null;
  let auth = null;

  function mostrarEstado(mensaje, tipo) {
    estado.textContent = mensaje;
    estado.className = "estado visible " + (tipo || "");
  }

  function traducirError(error) {
    const code = error && error.code ? error.code : "";
    const mensajes = {
      "auth/invalid-phone-number": "El número telefónico no tiene un formato válido.",
      "auth/invalid-verification-code": "El código introducido no es correcto.",
      "auth/code-expired": "El código ha caducado. Reinicia la prueba.",
      "auth/captcha-check-failed": "Falló la comprobación de la aplicación. Recarga la página e inténtalo de nuevo.",
      "auth/operation-not-allowed": "La autenticación telefónica no está habilitada en Firebase.",
      "auth/unauthorized-domain": "El dominio de esta página no está autorizado en Firebase.",
      "auth/too-many-requests": "Firebase ha limitado temporalmente los intentos. Espera antes de volver a probar."
    };
    return (mensajes[code] || "No se pudo completar la operación.") + (code ? " (" + code + ")" : "");
  }

  try {
    firebase.initializeApp(firebaseConfig);
    auth = firebase.auth();

    // Exclusivo para esta página de prueba: Firebase acepta solo números ficticios.
    // No copiar esta opción a las páginas de producción.
    auth.settings.appVerificationDisabledForTesting = true;

    auth.languageCode = "es";
    recaptchaVerifier = new firebase.auth.RecaptchaVerifier("recaptcha-container", {
      size: "normal"
    });
    recaptchaVerifier.render().catch((error) => {
      console.error(error);
      mostrarEstado("No se pudo inicializar el verificador de prueba: " + traducirError(error), "error");
    });
  } catch (error) {
    console.error(error);
    mostrarEstado("No se pudo inicializar Firebase. Comprueba la configuración web.", "error");
    botonEnviar.disabled = true;
  }

  botonEnviar.addEventListener("click", async () => {
    botonEnviar.disabled = true;
    mostrarEstado("Preparando la solicitud de verificación...", "");
    try {
      if (!auth || !recaptchaVerifier) {
        throw new Error("Firebase o el verificador todavía no están listos. Recarga la página.");
      }
      confirmationResult = await auth.signInWithPhoneNumber(numeroPrueba, recaptchaVerifier);
      panelCodigo.classList.add("visible");
      mostrarEstado("Solicitud aceptada. No se envió ningún SMS real. Introduce el código ficticio 123456.", "exito");
      campoCodigo.focus();
    } catch (error) {
      console.error(error);
      mostrarEstado(traducirError(error), "error");
      if (recaptchaVerifier) {
        try { await recaptchaVerifier.render(); } catch (_) {}
      }
      botonEnviar.disabled = false;
    }
  });

  botonVerificar.addEventListener("click", async () => {
    const codigo = campoCodigo.value.trim();
    if (!confirmationResult) {
      mostrarEstado("Primero debes iniciar la prueba de verificación.", "error");
      return;
    }
    if (codigo !== codigoPrueba) {
      mostrarEstado("Para este número ficticio, el código configurado es 123456.", "error");
      return;
    }

    botonVerificar.disabled = true;
    try {
      await confirmationResult.confirm(codigo);
      mostrarEstado("¡Verificación correcta! Firebase confirmó el número ficticio. No se creó una cuenta de Galantis Shop.", "exito");
      panelCodigo.classList.remove("visible");
      botonEnviar.disabled = true;
      // Cerramos la sesión temporal de Firebase: esta prueba no debe dejar un usuario conectado.
      await auth.signOut();
    } catch (error) {
      console.error(error);
      mostrarEstado(traducirError(error), "error");
      botonVerificar.disabled = false;
    }
  });
})();
</script>
<?php endif; ?>
</body>
</html>
