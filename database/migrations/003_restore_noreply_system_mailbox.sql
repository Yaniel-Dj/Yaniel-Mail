USE yaniel_mail;

-- Restaura el remitente técnico oficial. No borra cuentas personales registradas.
UPDATE users AS old_sender
SET username = 'noreply',
    email_address = 'noreply@yaniel.mail',
    password_hash = '!disabled-system-mailbox!',
    display_name = 'Yaniel Mail',
    role = 'admin',
    status = 'active'
WHERE old_sender.email_address IN ('yanielgm@yaniel.mail', 'yanielcms@yaniel.mail')
  AND NOT EXISTS (
    SELECT 1 FROM (
      SELECT id FROM users WHERE email_address = 'noreply@yaniel.mail'
    ) AS current_sender
    WHERE current_sender.id <> old_sender.id
  );

INSERT IGNORE INTO users
  (username, email_address, password_hash, display_name, role, status)
VALUES
  ('noreply', 'noreply@yaniel.mail', '!disabled-system-mailbox!', 'Yaniel Mail', 'admin', 'active');
