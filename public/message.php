<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
$user = require_auth();
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$systemEmail = strtolower((string) app_config('integration.system_email', 'noreply@yaniel.mail'));
if (!$id) { http_response_code(404); exit('Mensaje no encontrado.'); }
$q = db()->prepare(
    "SELECT m.*, s.username AS sender_username, s.display_name AS sender_name,
            s.email_address AS sender_email, r.email_address AS recipient_email
     FROM messages m
     JOIN users s ON s.id = m.sender_id
     JOIN users r ON r.id = m.recipient_id
     WHERE m.id = ? AND m.recipient_id = ? AND m.recipient_deleted_at IS NULL
       AND s.email_address = ?"
);
$q->execute([$id, $user['id'], $systemEmail]);
$message = $q->fetch();
if (!$message) { http_response_code(404); exit('Mensaje no encontrado.'); }
if ($message['read_at'] === null) {
    db()->prepare('UPDATE messages SET read_at = NOW() WHERE id = ? AND recipient_id = ?')
        ->execute([$id, $user['id']]);
    $message['read_at'] = date('Y-m-d H:i:s');
}
$body = e((string) $message['body']);
$body = preg_replace_callback('~https?://[^\\s<]+~iu', static function (array $match): string {
    $raw = $match[0];
    $link = rtrim($raw, '.!?;:),]');
    $suffix = substr($raw, strlen($link));
    if ($link === '') return $raw;
    return '<a href="' . $link . '" target="_blank" rel="noopener noreferrer">' . $link . '</a>' . $suffix;
}, $body) ?? $body;
layout_start((string) $message['subject'], $user);
?>
<main class="reading-card">
<div class="reading-actions"><a class="text-link" href="mailbox.php">← Volver al buzón</a></div>
<h1><?= e((string) $message['subject']) ?></h1>
<div class="message-meta"><strong>YanielCMS</strong><span><?= e((string) $message['sender_email']) ?></span><span>Para: <?= e((string) $message['recipient_email']) ?></span><time><?= e(date('d/m/Y H:i', strtotime($message['sent_at']))) ?></time></div>
<article class="message-body"><?= nl2br($body) ?></article>
</main>
<?php layout_end(); ?>