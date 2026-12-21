CONFIGURACION PRIVADA DE CORREO - VENTASHLG

CONFIGURACION SMTP
1. En InfinityFree, dentro de /htdocs/private/, copia smtp_config.example.php y nombra la copia smtp_config.php.
2. Edita smtp_config.php con tu cuenta Gmail y la contraseña de aplicación de 16 caracteres.
3. No reemplaces ni edites smtp_config.example.php.

IMPORTANTE
- No subas smtp_config.php a GitHub ni compartas su contenido.
- La carpeta private está protegida por .htaccess.
- El despliegue FTP excluye expresamente smtp_config.php para conservar las credenciales privadas.

CONFIGURACION DE BUSQUEDA INTELIGENTE (OPENAI)
1. En InfinityFree, dentro de /htdocs/private/, copia openai_config.example.php como openai_config.php.
2. Edita openai_config.php y coloca una clave API creada en OpenAI Platform.
3. Conserva el modelo gpt-4o-mini salvo que decidas configurar otro compatible.
4. No subas openai_config.php a GitHub ni compartas la clave.

La búsqueda tradicional seguirá funcionando aunque la API no esté configurada o falle.
La clave se utiliza exclusivamente desde PHP en el servidor.
