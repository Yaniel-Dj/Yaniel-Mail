# Yaniel Mail

Servicio interno de buzones para recibir mensajes automáticos enviados por YanielCMS. No es un servicio de correo entre usuarios ni envía correo a proveedores externos.

## Funciones
- Registro de una cuenta y dirección interna `@yaniel.mail`.
- Inicio y cierre de sesión.
- Un buzón de entrada por cuenta.
- Lectura de enlaces de activación, recuperación de contraseña y notificaciones de YanielCMS.
- API privada para que YanielCMS entregue mensajes mediante HMAC-SHA256.
- El remitente técnico `noreply@yaniel.mail` no puede iniciar sesión.

No hay redacción, envío entre usuarios, respuestas, carpetas de enviados ni papelera. Los mensajes solo se incorporan mediante la API autenticada de YanielCMS.

## Requisitos
- PHP 8.2+ con PDO, PDO MySQL y mbstring.
- MySQL 8.0+ o MariaDB compatible.
- Apache (Laragon recomendado).

## Instalación en Laragon
1. Clona la rama `main` en la carpeta `www`.
2. Configura Apache para que el DocumentRoot apunte a `public/`.
3. Abre la ruta `/install.php`.
4. Introduce los datos de conexión MySQL y la URL base.
5. Pulsa «Instalar Yaniel Mail». El asistente crea la base `yaniel_mail`, las tablas y únicamente el buzón técnico `noreply@yaniel.mail`. No crea una cuenta personal ni un administrador de acceso web.
6. Guarda el secreto API que se muestra al terminar y configura `YANIEL_MAIL_API_URL` y `YANIEL_MAIL_API_SECRET` en YanielCMS.
7. El instalador se bloquea automáticamente. No publiques `config/config.php`.

## Registro y recepción
Los usuarios se registran desde la página de Yaniel Mail. Su dirección se forma con el nombre elegido, por ejemplo `usuario@yaniel.mail`. Después inician sesión y solo pueden consultar su bandeja de entrada. YanielCMS debe enviar los mensajes a esa dirección mediante la API; el remitente siempre será `noreply@yaniel.mail`.

## Seguridad
- Contraseñas protegidas con `password_hash()`.
- Protección CSRF, consultas PDO preparadas y escape HTML.
- Sesiones con cookies HttpOnly y SameSite.
- La API valida una firma HMAC y solo permite que el remitente técnico del sistema inserte mensajes.
- Usa HTTPS antes de exponer el servicio en Internet.
- No publiques `config/config.php` ni el secreto API.

Si ya existe una instalación antigua, revisa y ejecuta la migración `003_restore_noreply_system_mailbox.sql` una sola vez para restaurar el remitente técnico oficial. Esta migración bloquea los antiguos buzones técnicos `yanielcms` y `yanielgm` (quedan suspendidos, sin acceso), conserva sus registros y mensajes, y deja `noreply@yaniel.mail` como remitente activo.