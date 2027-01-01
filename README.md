# Yaniel Mail

**Yaniel Mail** es el servicio interno de buzones de YanielCMS. Los jugadores crean una dirección `@yaniel.mail` y reciben en su bandeja los mensajes automáticos del CMS: activación de cuenta, recuperación de contraseña, confirmación de correo y avisos de seguridad.

No es un proveedor de correo público: no envía mensajes a Gmail/Outlook, no permite escribir a otros usuarios y no usa SMTP, Mailpit ni servicios externos. Los mensajes del sistema se entregan mediante una API privada autenticada con HMAC-SHA256.

## Qué incluye

- Pantalla de bienvenida con **Iniciar sesión** y **Crear cuenta**.
- Registro simplificado: el usuario escribe solo su nombre; Yaniel Mail añade `@yaniel.mail`.
- Contraseña del buzón independiente de la contraseña WoW, de **6 a 12 caracteres**.
- Inicio y cierre de sesión.
- Buzón de entrada y lectura de mensajes.
- API privada para que YanielCMS entregue mensajes.
- Remitente técnico fijo: **`noreply@yaniel.mail`**. No es una cuenta personal y no permite iniciar sesión.
- Sin redacción, envío entre usuarios, respuestas ni carpeta de enviados.

### Cómo se crea una dirección

En el registro solo se escribe el nombre de usuario. Por ejemplo, al escribir `yaniel`, la página muestra y crea `yaniel@yaniel.mail`. El nombre debe estar disponible. Se solicita contraseña y confirmación; no se pide introducir el dominio ni un nombre visible por separado.

## Requisitos

- PHP **8.2 o superior**.
- Extensiones PHP: **PDO**, **pdo_mysql** y **mbstring**.
- MySQL 8.0+ o MariaDB compatible.
- Apache con `mod_rewrite` no requerido por las rutas PHP actuales.
- Laragon recomendado para desarrollo local.

## Instalación nueva en Laragon

1. Clona o descarga la rama `main` del repositorio en una carpeta, por ejemplo `C:\\laragon\\www\\Yaniel-Mail`.
   ```bash
   git clone -b main https://github.com/Yaniel-Dj/Yaniel-Mail.git
   ```
2. Configura el sitio de Apache para que su **DocumentRoot apunte a la carpeta `public/`**, no a la raíz del repositorio. Ejemplo: `C:\\laragon\\www\\Yaniel-Mail\\public`.
3. Asegúrate de que Apache/PHP pueda escribir en las carpetas `config/` y `storage/`. El instalador guardará allí la configuración privada y el bloqueo de instalación.
4. Abre en el navegador la URL del sitio seguida de `/install.php`, por ejemplo `http://yaniel-mail.test/install.php`.
5. Completa el formulario:
   - Host MySQL: normalmente `127.0.0.1`.
   - Puerto: normalmente `3306`.
   - Base de datos: `yaniel_mail`.
   - Usuario y contraseña MySQL: los de tu instalación.
   - URL base: la URL del sitio, sin `/public`, `/install.php` ni `/api.php`; por ejemplo `http://yaniel-mail.test`.
6. Pulsa **Instalar Yaniel Mail**. El instalador crea la base `yaniel_mail` si no existe, ejecuta `database/schema.sql`, crea las tablas y registra únicamente el buzón técnico `noreply@yaniel.mail`. El usuario MySQL necesita permiso para crear la base de datos y tablas.
7. Al finalizar, copia el secreto API que aparece en pantalla y guárdalo de forma segura. **Solo se muestra una vez.**
8. El instalador crea `config/config.php` y `storage/installed.lock`; al detectar cualquiera de esos archivos, bloquea nuevas instalaciones. No borres esos archivos para “reparar” una instalación sin hacer antes una copia de seguridad.
9. Abre la página principal, crea un usuario de prueba y comprueba que puedes iniciar sesión y ver el buzón.

> El instalador no crea una cuenta administradora ni buzones personales. El único buzón creado automáticamente es el remitente técnico `noreply@yaniel.mail`; no tiene contraseña válida para iniciar sesión. Los jugadores se registran por su cuenta.

## Instalación manual (si no utilizas el asistente)

1. Crea la base `yaniel_mail` en MySQL e importa `database/schema.sql`.
2. Copia `config/config.example.php` como `config/config.php`.
3. Ajusta en `config/config.php` la URL base, los datos MySQL y `integration.api_secret`.
4. Genera un secreto aleatorio robusto de al menos 32 bytes y utiliza el mismo valor en YanielCMS.
5. Configura el DocumentRoot de Apache hacia `public/`.

No subas `config/config.php` al repositorio.

## Vincular con YanielCMS

En el archivo `.env` de YanielCMS configura:

- `YANIEL_MAIL_API_URL=http://yaniel-mail.test/api.php` — sustituye el host por la URL real de Yaniel Mail.
- `YANIEL_MAIL_API_SECRET=` — pega exactamente el secreto generado por el instalador.
- `YANIEL_MAIL_DOMAIN=yaniel.mail` — si tu versión de YanielCMS utiliza esta variable.

La URL debe apuntar al endpoint `/api.php`. YanielCMS y Yaniel Mail deben poder comunicarse desde el servidor PHP que ejecuta el CMS. La API valida las solicitudes mediante HMAC-SHA256; no basta con que las dos páginas estén abiertas en el navegador.

### Flujo de uso con el CMS

1. El jugador crea primero su buzón en Yaniel Mail, por ejemplo `usuario@yaniel.mail`.
2. En YanielCMS, desde **Mi cuenta**, vincula esa dirección y confirma la propiedad mediante el enlace que llega al buzón.
3. Los registros, activaciones, recuperaciones y avisos automáticos que implemente YanielCMS se entregan a través de la API.
4. Los enlaces de recuperación y activación se abren en YanielCMS; Yaniel Mail solo almacena y muestra el mensaje recibido.

Las cuentas de Yaniel Mail y las cuentas WoW son independientes. Vincular un buzón no concede permisos GM ni cambia el rango del personaje/cuenta.

Consulta [YANIELCMS-INTEGRATION.md](YANIELCMS-INTEGRATION.md) para el detalle técnico de la API y el flujo de integración.

## Actualizar una instalación existente

- Haz una copia de seguridad de la base `yaniel_mail` y de `config/config.php` antes de reemplazar archivos.
- Conserva `config/config.php`, `storage/installed.lock` y los datos de la base.
- No vuelvas a ejecutar el instalador sobre una instalación existente: se bloquea intencionadamente.
- Si la instalación antigua utilizaba otro buzón técnico, revisa la migración `database/migrations/003_restore_noreply_system_mailbox.sql` y ejecútala **una sola vez** en `yaniel_mail` tras verificar que corresponde al estado de tu base. La migración suspende los buzones técnicos antiguos `yanielcms` y `yanielgm`, conserva sus registros y mensajes, y restaura `noreply@yaniel.mail` como remitente oficial.

## Seguridad y operación

- Contraseñas almacenadas con `password_hash()`.
- Formularios protegidos con CSRF; consultas SQL preparadas y salida HTML escapada.
- Cookies de sesión HttpOnly y SameSite.
- API autenticada con HMAC-SHA256.
- No publiques `config/config.php`, el secreto API ni credenciales MySQL.
- En producción, usa HTTPS y restringe los permisos de escritura de `config/` y `storage/`.
- No expongas el directorio raíz del repositorio como DocumentRoot: publica únicamente `public/`.

## Comprobaciones rápidas

- ¿No abre el instalador? Verifica que Apache apunte a `public/` y que estés usando `/install.php`.
- ¿Falla la conexión MySQL? Revisa host, puerto, usuario, contraseña y permisos para crear base/tablas.
- ¿No permite crear el buzón? Comprueba que el nombre no esté ocupado y que la contraseña tenga entre 6 y 12 caracteres.
- ¿YanielCMS no entrega mensajes? Comprueba la URL completa `/api.php`, que ambos servicios sean accesibles desde PHP, que el secreto HMAC coincida y que el buzón destinatario exista y esté activo.
