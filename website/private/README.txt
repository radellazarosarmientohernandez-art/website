CONFIGURACION PRIVADA DE CORREO Y FIREBASE - GALANTIS SHOP

CONFIGURACION SMTP
1. En InfinityFree, dentro de /htdocs/private/, copia smtp_config.example.php y nombra la copia smtp_config.php.
2. Edita smtp_config.php con tu cuenta Gmail y la contraseña de aplicación de 16 caracteres.
3. No reemplaces ni edites smtp_config.example.php.

CONFIGURACION FIREBASE SMS
1. En InfinityFree, dentro de /htdocs/private/, copia firebase_config.example.php y nombra la copia firebase_config.php.
2. Completa los valores apiKey, authDomain, projectId, messagingSenderId y appId con los datos de la aplicación web creada en Firebase.
3. No reemplaces ni edites firebase_config.example.php.

IMPORTANTE
- No subas smtp_config.php ni firebase_config.php a GitHub ni compartas sus contenidos.
- La carpeta private está protegida por .htaccess.
- El despliegue FTP excluye expresamente ambos archivos reales para conservar las credenciales privadas.
- La página /prueba_sms.php está protegida para administradores y utiliza solamente el número ficticio +15555550101 y el código 123456 configurados en Firebase.
- La opción appVerificationDisabledForTesting está activada exclusivamente en esa página de prueba. No debe usarse en producción.
- La prueba SMS no envía mensajes reales ni crea cuentas de Galantis Shop.
