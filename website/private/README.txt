CONFIGURACION PRIVADA - VENTASHLG

CONFIGURACION SMTP
1. En InfinityFree, dentro de /htdocs/private/, copia smtp_config.example.php y nombra la copia smtp_config.php.
2. Edita smtp_config.php con tu cuenta Gmail y la contraseña de aplicación de 16 caracteres.
3. No reemplaces ni edites smtp_config.example.php.

CONFIGURACION DE BUSQUEDA INTELIGENTE (GEMINI)
1. En InfinityFree, dentro de /htdocs/private/, copia gemini_config.example.php como gemini_config.php.
2. Edita gemini_config.php y coloca allí la clave creada en Google AI Studio.
3. El modelo inicial configurado es gemini-3.5-flash-lite. Si tu panel de AI Studio no permite ese modelo, se podrá cambiar por uno disponible para tu proyecto.
4. No subas gemini_config.php a GitHub ni compartas la clave.

SEGURIDAD Y FUNCIONAMIENTO
- La carpeta private está protegida por .htaccess.
- El despliegue FTP excluye expresamente los archivos privados de credenciales.
- La clave se utiliza exclusivamente desde PHP en el servidor.
- La IA solo interpreta la búsqueda y devuelve filtros permitidos; nunca genera SQL.
- La búsqueda tradicional seguirá funcionando aunque Gemini no esté configurado, no tenga cuota o falle.
