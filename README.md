# Yaniel Mail

Servicio de mensajería web independiente de YanielCMS.

## Objetivo

Crear una plataforma local de buzones privados y mensajería entre usuarios, compatible con Laragon, PHP y MySQL. La arquitectura se ampliará más adelante para integrar SMTP/IMAP y correo externo.

## Estado actual

Primera base del proyecto en la rama `pruebas`:
- Página inicial adaptable.
- Configuración local de ejemplo.
- Conexión PDO preparada.
- Esquema inicial de usuarios y mensajes.
- Exclusión de credenciales y archivos locales mediante `.gitignore`.

**Todavía no es un servidor SMTP/IMAP** y aún no permite registrar usuarios ni enviar mensajes. Esas funciones se implementarán y probarán en siguientes etapas.

## Requisitos

- PHP 8.2+
- MySQL 8.0+ o MariaDB compatible
- Apache (Laragon recomendado)
- Extensiones PHP PDO y PDO MySQL

## Instalación local

1. Clona el repositorio y selecciona la rama `pruebas`.
2. Configura el directorio público del sitio para que apunte a `public/`.
3. Crea la base de datos importando `database/schema.sql` en MySQL.
4. Copia `config/config.example.php` como `config/config.php`.
5. Ajusta host, puerto, base de datos y credenciales en `config/config.php`.
6. Abre el dominio local configurado en Apache/Laragon.

No subas `config/config.php` ni contraseñas al repositorio.

## Principios de seguridad

- Cada usuario solo podrá consultar mensajes donde sea remitente o destinatario.
- Contraseñas con `password_hash()` y `password_verify()`.
- Consultas preparadas con PDO.
- Protección CSRF, validación de entradas y control de sesión.
- Los archivos adjuntos se almacenarán fuera del directorio público y se validarán antes de descargarse.

## Ramas

- `main`: base inicial del proyecto.
- `pruebas`: desarrollo y validación antes de integrar cambios en `main`.
