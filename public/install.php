<?php
declare(strict_types=1);

/*
 * Instalador inicial de Yaniel Mail.
 * El DocumentRoot de Apache debe apuntar a /public.
 */
$root = dirname(__DIR__);
$configPath = $root . '/config/config.php';
$lockPath = $root . '/storage/installed.lock';
$errors = [];
$installed = false;
$apiSecret = '';
$baseUrl = '';
$systemEmail = 'noreply@yaniel.mail';

if (is_file($lockPath) || is_file($configPath)) {
    http_response_code(403);
    $blocked = true;
} else {
    $blocked = false;
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_name('yaniel_mail_installer');
        session_start();
    }
    if (empty($_SESSION['installer_csrf'])) {
        $_SESSION['installer_csrf'] = bin2hex(random_bytes(32));
    }

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        $token = (string)($_POST['_csrf'] ?? '');
        if (!hash_equals((string)$_SESSION['installer_csrf'], $token)) {
            $errors[] = 'La sesión del instalador expiró. Recarga la página e inténtalo de nuevo.';
        } else {
            $dbHost = trim((string)($_POST['db_host'] ?? '127.0.0.1'));
            $dbPort = (int)($_POST['db_port'] ?? 3306);
            $dbName = trim((string)($_POST['db_name'] ?? 'yaniel_mail'));
            $dbUser = trim((string)($_POST['db_user'] ?? 'root'));
            $dbPass = (string)($_POST['db_pass'] ?? '');
            $baseUrl = rtrim(trim((string)($_POST['base_url'] ?? '')), '/');
            $adminUser = strtolower(trim((string)($_POST['admin_user'] ?? 'yaniel')));
            $adminName = trim((string)($_POST['admin_name'] ?? 'Yaniel GM'));
            $adminEmail = strtolower(trim((string)($_POST['admin_email'] ?? 'yanielgm@yaniel.mail')));
            $adminPass = (string)($_POST['admin_pass'] ?? '');
            $adminPass2 = (string)($_POST['admin_pass_confirm'] ?? '');

            if ($dbHost === '' || $dbPort < 1 || $dbPort > 65535) $errors[] = 'Comprueba el host y el puerto de MySQL.';
            if (!preg_match('/^[A-Za-z0-9_]+$/', $dbName)) $errors[] = 'El nombre de la base de datos solo puede contener letras, números y guion bajo.';
            if ($dbUser === '') $errors[] = 'Indica el usuario de MySQL.';
            if (!filter_var($baseUrl, FILTER_VALIDATE_URL) || !in_array((string)parse_url($baseUrl, PHP_URL_SCHEME), ['http','https'], true)) $errors[] = 'Indica la URL completa donde abrirás Yaniel Mail (http o https).';
            if (!preg_match('/^[a-z0-9][a-z0-9._-]{2,31}$/', $adminUser)) $errors[] = 'El usuario administrador debe tener entre 3 y 32 caracteres válidos.';
            if ($adminName === '' || mb_strlen($adminName) > 80) $errors[] = 'Indica un nombre visible de hasta 80 caracteres.';
            if (!filter_var($adminEmail, FILTER_VALIDATE_EMAIL) || !str_ends_with($adminEmail, '@yaniel.mail')) $errors[] = 'Indica un correo válido del dominio yaniel.mail.';
            if (strlen($adminPass) < 6 || strlen($adminPass) > 12) $errors[] = 'La contraseña del administrador debe tener entre 6 y 12 caracteres.';
            if ($adminPass !== $adminPass2) $errors[] = 'Las contraseñas del administrador no coinciden.';

            if (!$errors) {
                try {
                    $serverDsn = sprintf('mysql:host=%s;port=%d;charset=utf8mb4', $dbHost, $dbPort);
                    $pdo = new PDO($serverDsn, $dbUser, $dbPass, [
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                        PDO::ATTR_EMULATE_PREPARES => false,
                    ]);
                    $pdo->exec('CREATE DATABASE IF NOT EXISTS `' . $dbName . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
                    $pdo->exec('USE `' . $dbName . '`');

                    $schemaPath = $root . '/database/schema.sql';
                    if (!is_file($schemaPath)) throw new RuntimeException('No se encontró database/schema.sql.');
                    $schema = file_get_contents($schemaPath);
                    if (!is_string($schema)) throw new RuntimeException('No se pudo leer database/schema.sql.');
                    $schema = preg_replace('/^\s*CREATE\s+DATABASE\s+IF\s+NOT\s+EXISTS[^;]+;\s*/im', '', $schema);
                    $schema = preg_replace('/^\s*USE\s+[^;]+;\s*/im', '', $schema);
                    $statements = preg_split('/;\s*(?:\r?\n|$)/', (string)$schema);
                    foreach ($statements as $statement) {
                        $statement = trim($statement);
                        if ($statement !== '') $pdo->exec($statement);
                    }

                    $check = $pdo->prepare('SELECT id FROM users WHERE username = ? OR email_address = ? LIMIT 1');
                    $check->execute([$adminUser, $adminEmail]);
                    if ($check->fetch()) throw new RuntimeException('El usuario administrador ya existe. Si estás reinstalando, no sobrescribas una instalación con datos.');

                    $insert = $pdo->prepare("INSERT INTO users (username,email_address,password_hash,display_name,role,status) VALUES (?,?,?,?, 'admin','active')");
                    $insert->execute([$adminUser, $adminEmail, password_hash($adminPass, PASSWORD_DEFAULT), $adminName]);

                    $apiSecret = bin2hex(random_bytes(32));
                    $config = [
                        'app' => ['name' => 'Yaniel Mail', 'base_url' => $baseUrl, 'mail_domain' => 'yaniel.mail', 'environment' => 'production'],
                        'database' => ['host' => $dbHost, 'port' => $dbPort, 'name' => $dbName, 'username' => $dbUser, 'password' => $dbPass, 'charset' => 'utf8mb4'],
                        'integration' => ['api_secret' => $apiSecret, 'system_email' => $systemEmail],
                    ];
                    $configDir = dirname($configPath);
                    if (!is_dir($configDir) && !mkdir($configDir, 0750, true) && !is_dir($configDir)) throw new RuntimeException('No se pudo crear la carpeta config/.');
                    $configSource = "<?php\ndeclare(strict_types=1);\n\nreturn " . var_export($config, true) . ";\n";
                    $tmpConfig = $configPath . '.tmp';
                    if (file_put_contents($tmpConfig, $configSource, LOCK_EX) === false || !rename($tmpConfig, $configPath)) {
                        @unlink($tmpConfig);
                        throw new RuntimeException('No se pudo guardar config/config.php. Comprueba los permisos de la carpeta config/.');
                    }

                    $storage = $root . '/storage';
                    if (!is_dir($storage) && !mkdir($storage, 0750, true) && !is_dir($storage)) throw new RuntimeException('No se pudo crear storage/.');
                    $lockContents = "Yaniel Mail instalado: " . gmdate('c') . "\n";
                    if (file_put_contents($lockPath, $lockContents, LOCK_EX) === false) throw new RuntimeException('No se pudo crear el bloqueo de instalación. Elimina el acceso público al instalador y revisa permisos.');
                    $installed = true;
                } catch (Throwable $e) {
                    $errors[] = 'No se pudo completar la instalación: ' . $e->getMessage();
                    error_log('[yaniel-mail:installer] ' . $e->getMessage());
                }
            }
        }
    }
}

function h(string $value): string { return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
?>
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow"><title>Instalar Yaniel Mail</title>
<style>
:root{color-scheme:dark;--bg:#0b1020;--panel:#141d31;--line:#293750;--muted:#aab7cc;--accent:#7c9cff;--text:#f4f7ff}
*{box-sizing:border-box}body{margin:0;background:radial-gradient(ellipse at top,#1a2b4a 0,#0b1020 55%);color:var(--text);font:15px/1.55 system-ui,-apple-system,Segoe UI,sans-serif;min-height:100vh;padding:36px 16px}
main{max-width:760px;margin:0 auto}.brand{display:flex;align-items:center;gap:12px;font-weight:800;font-size:21px;margin-bottom:24px}.mark{display:grid;place-items:center;width:42px;height:42px;border-radius:14px;background:linear-gradient(135deg,#7295ff,#8b65d6);font-size:22px}
.card{background:rgba(20,29,49,.96);border:1px solid var(--line);border-radius:20px;padding:clamp(20px,4vw,34px);box-shadow:0 24px 80px #0005}h1{font-size:clamp(27px,5vw,36px);line-height:1.15;margin:5px 0 10px}.muted,.hint{color:var(--muted)}.eyebrow{color:#9db3ff;font-size:12px;font-weight:800;letter-spacing:.13em}
.grid{display:grid;grid-template-columns:1fr 1fr;gap:15px}.section{margin-top:26px;padding-top:20px;border-top:1px solid var(--line)}h2{font-size:17px;margin:0 0 14px}label{display:block;font-size:13px;font-weight:650;margin-bottom:13px}input{display:block;width:100%;margin-top:6px;background:#0c1425;color:var(--text);border:1px solid #34435e;border-radius:10px;padding:12px;font:inherit;outline:none}input:focus{border-color:var(--accent);box-shadow:0 0 0 3px #7c9cff22}.full{grid-column:1/-1}.button{border:0;border-radius:11px;padding:14px 18px;background:linear-gradient(100deg,#688bff,#8d70dc);color:white;font:700 15px inherit;cursor:pointer;width:100%;margin-top:22px}.notice{padding:12px 14px;border-radius:10px;margin:12px 0;background:#45242b;border:1px solid #85434d;color:#ffdce1}.success{background:#153b32;border-color:#28745f}.secret{overflow-wrap:anywhere;padding:13px;background:#0a1324;border:1px solid #34435e;border-radius:10px;font-family:ui-monospace,monospace}.small{font-size:13px}.checks{padding-left:20px;color:var(--muted)}@media(max-width:580px){.grid{grid-template-columns:1fr}.full{grid-column:auto}}
</style></head>
<body><main><div class="brand"><span class="mark">Y</span> Yaniel Mail · Instalador</div><section class="card">
<?php if ($blocked): ?>
<p class="eyebrow">INSTALACIÓN PROTEGIDA</p><h1>Yaniel Mail ya está configurado</h1><p class="muted">Se encontró config/config.php o el bloqueo de instalación. Por seguridad, este instalador no permite reinstalar ni sobrescribir datos.</p><p class="small">Abre la página principal de Yaniel Mail. Si necesitas reinstalar, hazlo manualmente después de respaldar la base de datos y retirar de forma segura el bloqueo.</p>
<?php elseif ($installed): ?>
<p class="eyebrow">INSTALACIÓN COMPLETADA</p><h1>¡Yaniel Mail está instalado!</h1><div class="notice success">La base de datos, las tablas, el buzón del sistema y la cuenta administradora se crearon correctamente.</div>
<h2>Cuenta administradora</h2><p><?=h($adminUser)?>@yaniel.mail</p>
<h2>Clave API para YanielCMS</h2><p class="muted small">Copia esta clave ahora y guárdala en un lugar seguro. No volverá a mostrarse.</p><div class="secret"><?=h($apiSecret)?></div>
<p class="small">En YanielCMS configura <strong>YANIEL_MAIL_API_URL</strong> con <code><?=h($baseUrl)?>/api.php</code> y <strong>YANIEL_MAIL_API_SECRET</strong> con la clave anterior. Usa exactamente la misma clave en ambos proyectos.</p>
<ul class="checks"><li>El remitente técnico creado es <?=h($systemEmail)?>.</li><li>El instalador quedó bloqueado automáticamente.</li><li>Configura Apache con DocumentRoot en la carpeta public/.</li><li>Activa HTTPS antes de publicar el servicio.</li></ul><p><a class="button" href="index.php" style="display:block;text-align:center;text-decoration:none">Abrir Yaniel Mail</a></p>
<?php else: ?>
<p class="eyebrow">ASISTENTE DE CONFIGURACIÓN</p><h1>Instala tu servidor Yaniel Mail</h1><p class="muted">Completa los datos de MySQL, crea la cuenta administradora y deja lista la conexión privada con YanielCMS.</p>
<?php foreach($errors as $error): ?><div class="notice"><?=h($error)?></div><?php endforeach; ?>
<form method="post" autocomplete="off"><input type="hidden" name="_csrf" value="<?=h((string)$_SESSION['installer_csrf'])?>">
<div class="section"><h2>1. Conexión MySQL</h2><div class="grid">
<label>Host<input name="db_host" required value="<?=h((string)($_POST['db_host']??'127.0.0.1'))?>"></label>
<label>Puerto<input name="db_port" type="number" min="1" max="65535" required value="<?=h((string)($_POST['db_port']??'3306'))?>"></label>
<label>Base de datos<input name="db_name" required value="<?=h((string)($_POST['db_name']??'yaniel_mail'))?>"></label>
<label>Usuario MySQL<input name="db_user" required value="<?=h((string)($_POST['db_user']??'root'))?>"></label>
<label class="full">Contraseña MySQL<input name="db_pass" type="password" autocomplete="new-password"></label>
</div></div>
<div class="section"><h2>2. Dirección de Yaniel Mail</h2><label>URL pública o local<input name="base_url" type="url" required placeholder="https://mail.tudominio.com" value="<?=h((string)($_POST['base_url']??''))?>"></label><p class="hint small">No incluyas /public ni /api.php al final. Apache debe apuntar directamente a la carpeta public/.</p></div>
<div class="section"><h2>3. Cuenta administradora principal</h2><div class="grid">
<label>Nombre de usuario<input name="admin_user" required minlength="3" maxlength="32" value="<?=h((string)($_POST['admin_user']??'yaniel'))?>"></label>
<label>Nombre visible<input name="admin_name" required maxlength="80" value="<?=h((string)($_POST['admin_name']??'Yaniel GM'))?>"></label>
<label class="full">Correo de tu cuenta GM<input name="admin_email" type="email" required value="<?=h((string)($_POST['admin_email']??'yanielgm@yaniel.mail'))?>"></label>
<label>Contraseña (de 6 a 12 caracteres)<input name="admin_pass" type="password" minlength="6" maxlength="12" required autocomplete="new-password"></label>
<label>Repite la contraseña<input name="admin_pass_confirm" type="password" minlength="6" maxlength="12" required autocomplete="new-password"></label>
</div><p class="hint small">Esta será la primera cuenta con rol admin de Yaniel Mail. Es independiente de la contraseña y los permisos GM4 de World of Warcraft.</p></div>
<button class="button" type="submit">Instalar Yaniel Mail</button>
</form>
<?php endif; ?>
</section></main></body></html>
