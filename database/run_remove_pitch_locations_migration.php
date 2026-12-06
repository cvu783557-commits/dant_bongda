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

foreach (['latitude', 'longitude'] as $column) {
    $exists = $pdo->query("SHOW COLUMNS FROM pitches LIKE '{$column}'")->fetch();
    if ($exists) {
        $pdo->exec("ALTER TABLE pitches DROP COLUMN {$column}");
        echo "Removed pitches.{$column}\n";
    }
}

echo "Pitch GPS columns removed.\n";
