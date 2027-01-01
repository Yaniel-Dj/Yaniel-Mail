# Integración con YanielCMS

Yaniel Mail recibe mensajes automáticos de YanielCMS mediante una API interna autenticada con HMAC-SHA256. No utiliza SMTP, Mailpit ni servicios externos.

## Preparación de Yaniel Mail

1. En una instalación nueva, importa database/schema.sql. Si ya tenías Yaniel Mail instalado, ejecuta database/migrations/003_noreply_system_mailbox.sql para migrar el remitente.
2. Copia config/config.example.php a config/config.php.
3. Configura la conexión a yaniel_mail.
4. Genera un secreto aleatorio de al menos 32 bytes y colócalo en integration.api_secret.
5. Mantén integration.system_email como noreply@yaniel.mail, salvo que cambies también el buzón administrativo del sistema creado por el SQL.
6. Configura el DocumentRoot del sitio hacia public/. La API estará disponible en /api.php.

El buzón técnico noreply@yaniel.mail es el remitente oficial de los avisos automáticos. Su contraseña está deshabilitada y no debe utilizarse para iniciar sesión.

## Preparación de YanielCMS

En el .env de YanielCMS configura:

- YANIEL_MAIL_API_URL=http://yaniel-mail.test/api.php (ajusta el host a tu instalación).
- YANIEL_MAIL_API_SECRET= el mismo secreto configurado en Yaniel Mail.
- YANIEL_MAIL_DOMAIN=yaniel.mail.

En producción utiliza HTTPS para la URL de la API. No publiques el secreto ni lo guardes en Git.

## Flujo

- El registro de YanielCMS comprueba por API que la dirección @yaniel.mail existe y está activa antes de crear la cuenta del reino.
- Los avisos de registro pendiente, activación/desactivación y seguridad se guardan como mensajes privados en ese buzón.
- La recuperación de contraseña genera un token aleatorio, almacena únicamente su hash en la base de datos de YanielCMS y envía el enlace al buzón Yaniel Mail. El enlace caduca a los 30 minutos y se consume una sola vez.
- Yaniel Mail y YanielCMS conservan bases de datos y credenciales de usuario independientes.

## Diagnóstico

Si YanielCMS no puede entregar mensajes, comprueba que ambos sitios sean accesibles desde el servidor PHP de YanielCMS, que el secreto coincida, que la API esté publicada y que exista el buzón técnico. La API no devuelve contraseñas ni permite consultar mensajes.
