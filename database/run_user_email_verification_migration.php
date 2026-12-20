<?php

require __DIR__ . '/../vendor/autoload.php';

use Dotenv\Dotenv;

Dotenv::createImmutable(__DIR__ . '/..')->load();

$pdo = new PDO(
    'mysql:host=' . $_ENV['DB_HOST'] . ';port=' . $_ENV['DB_PORT']
        . ';dbname=' . $_ENV['DB_NAME'] . ';charset=utf8mb4',
    $_ENV['DB_USERNAME'],
    $_ENV['DB_PASSWORD'],
    [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]
);

$columns = [
    'email_verified_at' => 'DATETIME NULL DEFAULT NULL AFTER email',
    'pending_email' => 'VARCHAR(100) NULL DEFAULT NULL AFTER email_verified_at',
    'email_verification_token_hash' => 'CHAR(64) NULL DEFAULT NULL AFTER pending_email',
    'email_verification_expires_at' => 'DATETIME NULL DEFAULT NULL AFTER email_verification_token_hash',
    'email_verification_sent_at' => 'DATETIME NULL DEFAULT NULL AFTER email_verification_expires_at',
];

$existingColumns = $pdo->query('SHOW COLUMNS FROM users')->fetchAll(PDO::FETCH_COLUMN);
foreach ($columns as $name => $definition) {
    if (!in_array($name, $existingColumns, true)) {
        $pdo->exec("ALTER TABLE users ADD COLUMN `{$name}` {$definition}");
        echo "Added users.{$name}\n";
    }
}

$indexes = $pdo->query('SHOW INDEX FROM users')->fetchAll(PDO::FETCH_COLUMN, 2);
if (!in_array('uq_users_email_verification_token_hash', $indexes, true)) {
    $pdo->exec(
        'CREATE UNIQUE INDEX uq_users_email_verification_token_hash
         ON users (email_verification_token_hash)'
    );
    echo "Added email verification token index\n";
}

echo "User email verification migration completed.\n";
