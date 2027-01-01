# Yaniel Mail

Servicio de mensajería web independiente de YanielCMS.

## Objetivo

Crear una plataforma local de buzones privados y mensajería entre usuarios, compatible con Laragon, PHP y MySQL. La arquitectura se ampliará más adelante para integrar SMTP/IMAP y correo externo.

## Estado actual

Primera base del proyecto en la rama principal `main`:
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

1. Clona el repositorio y utiliza la rama `main`.
2. Configura el directorio público del sitio para que apunte a `public/`.
3. Crea la base de datos importando `database/schema.sql` en MySQL.
4. Copia `config/config.example.php` como `config/config.php`.
5. Ajusta host, puerto, base de datos y credenciales en `config/config.php`.
6. Configura Apache para servir el directorio `public/` como raíz web.

## Seguridad prevista

- Contraseñas almacenadas mediante `password_hash()`.
- Consultas SQL preparadas con PDO.
- Escape de salida HTML.
- Sesiones con cookies HttpOnly y SameSite.
- Protección CSRF y límites de intentos en los formularios de autenticación.
- Cada buzón solo podrá consultar sus propios mensajes.

## Alcance

La primera etapa será un sistema local de cuentas y mensajes internos entre usuarios de Yaniel Mail. No se enviarán correos a Gmail, Outlook u otros proveedores hasta implementar y configurar un servicio SMTP/IMAP real.
