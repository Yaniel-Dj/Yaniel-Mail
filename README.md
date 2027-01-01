# Yaniel Mail

Servicio web independiente de YanielCMS para crear direcciones internas \`@yaniel.mail\` y enviar mensajes privados entre cuentas.

## Funciones incluidas
- Registro de cuentas y direcciones únicas.
- Inicio y cierre de sesión.
- Contraseñas protegidas con \`password_hash()\`.
- Buzones privados: recibidos, enviados y papelera.
- Redacción, envío, lectura y respuesta de mensajes internos.
- Protección CSRF, consultas PDO preparadas y escape HTML.
- Sesiones con cookies HttpOnly y SameSite.

## Requisitos
- PHP 8.2+ con PDO, PDO MySQL y mbstring.
- MySQL 8.0+ o MariaDB compatible.
- Apache (Laragon recomendado).

## Instalación en Laragon
1. Clona la rama \`main\` en la carpeta \`www\`.
2. Crea/importa la base de datos ejecutando \`database/schema.sql\`.
3. Copia \`config/config.example.php\` a \`config/config.php\`.
4. Configura host, puerto, usuario y contraseña MySQL.
5. Configura Apache para que el DocumentRoot apunte a la carpeta \`public/\`.
6. Ajusta \`app.base_url\` en \`config/config.php\` a la URL local del proyecto.
7. Abre la web y crea tu primera cuenta desde «Crear mi correo».

## Direcciones y alcance
Las direcciones son internas a la plataforma. Un usuario puede enviar mensajes a otra cuenta activa del mismo dominio. No se envían correos a Gmail, Outlook ni a servidores externos: para eso hará falta integrar y configurar SMTP y, si se desea recibir correo externo, IMAP o un servicio equivalente.

## Seguridad y operación
- No publiques \`config/config.php\`; está excluido por Git.
- Usa HTTPS antes de exponer el servicio en Internet.
- Mantén PHP, MySQL y el servidor web actualizados.
- La papelera aplica borrado lógico individual: cada participante puede retirar el mensaje de su propia vista.
- El esquema SQL crea las tablas iniciales. Si ya importaste una versión anterior, vuelve a ejecutar el archivo: usa \`CREATE TABLE IF NOT EXISTS\` y no borra los datos existentes.
