<?php
// Copy to config.php (or to secret_santa_config.php one level above the web root)
// and fill in real values. The real file must never be committed.
return [
    'db' => [
        'host'     => 'localhost',
        'port'     => 3306,
        'user'     => 'DB_USER',
        'password' => 'DB_PASSWORD',
        'database' => 'DB_NAME',
        // Connection charset. Use 'utf8mb4' once the tables are converted
        // (sql/2026-12-09_utf8mb4_and_fixes.sql); leave it out on latin1 tables.
        'charset'  => 'utf8mb4',
    ],
    'smtp' => [
        'host'     => 'mail.example.com',
        'port'     => 465,
        'user'     => 'secretsanta@example.com',
        'password' => 'SMTP_PASSWORD',
    ],
    'base_url'   => 'https://example.com/site/secret_santa', // no trailing slash
    'mail_from'  => 'secretsanta@example.com',
    'from_name'  => 'Amigo Secreto',
    'footer'     => 'Nos vemos el 24!',
    'logo_text'  => 'GF',
    'mail_image' => '',            // optional image URL shown at the top of the link email
];
