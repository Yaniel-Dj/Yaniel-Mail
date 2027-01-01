<?php
declare(strict_types=1);

/*
 * Copia este archivo como config.php y completa tus datos locales.
 * config.php está excluido de Git para no publicar credenciales.
 */
return [
    'app' => [
        'name' => 'Yaniel Mail',
        'base_url' => 'http://yaniel-mail.test',
        'mail_domain' => 'yaniel.mail',
        'environment' => 'local',
    ],
    'database' => [
        'host' => '127.0.0.1',
        'port' => 3306,
        'name' => 'yaniel_mail',
        'username' => 'root',
        'password' => '',
        'charset' => 'utf8mb4',
    ],
];
