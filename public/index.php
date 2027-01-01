<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';

$appName = (string) app_config('app.name', 'Yaniel Mail');
$mailDomain = (string) app_config('app.mail_domain', 'yaniel.mail');
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#111827">
  <title><?= e($appName) ?></title>
  <link rel="stylesheet" href="assets/css/app.css">
</head>
<body>
  <main class="shell">
    <header class="topbar">
      <a class="brand" href="./"><span class="brand-mark">Y</span> <?= e($appName) ?></a>
      <span class="local-label">Proyecto local</span>
    </header>
    <section class="hero">
      <div class="hero-copy">
        <p class="eyebrow">TU CORREO, TU ESPACIO</p>
        <h1>Una bandeja propia para cada persona.</h1>
        <p class="intro">Crea tu dirección, entra a tu buzón y comunícate con otros usuarios de Yaniel Mail.</p>
        <div class="actions">
          <a class="button primary" href="register.php">Crear mi correo</a>
          <a class="button secondary" href="login.php">Iniciar sesión</a>
        </div>
        <p class="address-hint">Tus direcciones usarán el dominio interno <strong>@<?= e($mailDomain) ?></strong>.</p>
      </div>
      <aside class="preview" aria-label="Vista previa de la bandeja de entrada">
        <div class="preview-head"><span></span><span></span><span></span><b>Bandeja de entrada</b></div>
        <div class="preview-row active"><span class="avatar">Y</span><div><strong>Yaniel Mail</strong><small>Bienvenido a tu nuevo buzón</small></div><time>Ahora</time></div>
        <div class="preview-row"><span class="avatar alt">A</span><div><strong>Administración</strong><small>Tu cuenta está preparada</small></div><time>Hoy</time></div>
        <div class="preview-row"><span class="avatar violet">M</span><div><strong>Mensajes privados</strong><small>Tu correspondencia, organizada</small></div><time>Ayer</time></div>
        <div class="preview-footer"><span class="dot"></span> Buzón privado · Acceso protegido</div>
      </aside>
    </section>
    <footer>Yaniel Mail · Servicio independiente de YanielCMS</footer>
  </main>
</body>
</html>
