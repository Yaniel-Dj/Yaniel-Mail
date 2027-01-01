<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
require_guest();
$domain = (string) app_config('app.mail_domain', 'yaniel.mail');
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $username = strtolower(trim((string) ($_POST['username'] ?? '')));
    $display = trim((string) ($_POST['display_name'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['password_confirm'] ?? '');
    if (!preg_match('/^[a-z0-9][a-z0-9._-]{2,31}$/', $username)) $errors[] = 'El usuario debe tener 3–32 caracteres: letras, números, punto, guion o guion bajo.';
    if ($display !== '' && mb_strlen($display) > 80) $errors[] = 'El nombre visible no puede superar 80 caracteres.';
    if (strlen($password) < 6 || strlen($password) > 12) $errors[] = 'La contraseña debe tener entre 6 y 12 caracteres.';
    if ($password !== $confirm) $errors[] = 'Las contraseñas no coinciden.';
    if (!$errors) {
        $email = $username . '@' . $domain;
        $q = db()->prepare('SELECT id FROM users WHERE username = ? OR email_address = ?');
        $q->execute([$username, $email]);
        if ($q->fetch()) {
            $errors[] = 'Ese nombre de usuario ya está registrado.';
        } else {
            $q = db()->prepare('INSERT INTO users(username, email_address, password_hash, display_name) VALUES(?,?,?,?)');
            $q->execute([$username, $email, password_hash($password, PASSWORD_DEFAULT), $display !== '' ? $display : $username]);
            session_regenerate_id(true);
            $_SESSION['user'] = ['id' => (int) db()->lastInsertId(), 'username' => $username, 'email_address' => $email, 'display_name' => $display !== '' ? $display : $username, 'role' => 'user'];
            flash('Tu buzón ya está creado. ¡Bienvenido!');
            redirect('mailbox.php');
        }
    }
}
layout_start('Crear cuenta');
?>
<main class="auth-card">
<p class="eyebrow">NUEVA CUENTA</p><h1>Crea tu buzón</h1>
<p class="muted">Tu dirección personal será <strong>@<?= e($domain) ?></strong>. Aquí recibirás los enlaces y avisos automáticos de YanielCMS.</p>
<?php foreach ($errors as $error): ?><div class="notice error"><?= e($error) ?></div><?php endforeach; ?>
<form method="post" class="form-stack">
<input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
<label>Nombre de usuario<div class="email-input"><input name="username" required minlength="3" maxlength="32" pattern="[A-Za-z0-9._-]+" value="<?= e($_POST['username'] ?? '') ?>"><span>@<?= e($domain) ?></span></div></label>
<label>Nombre visible<input name="display_name" maxlength="80" value="<?= e($_POST['display_name'] ?? '') ?>"></label>
<label>Contraseña<input type="password" name="password" minlength="6" maxlength="12" autocomplete="new-password" required></label>
<label>Repite la contraseña<input type="password" name="password_confirm" minlength="6" maxlength="12" autocomplete="new-password" required></label>
<button class="button primary full" type="submit">Crear mi buzón</button>
</form>
<p class="form-foot">¿Ya tienes cuenta? <a href="login.php">Inicia sesión</a></p>
</main>
<?php layout_end(); ?>