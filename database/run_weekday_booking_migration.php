<?php

require __DIR__ . '/../vendor/autoload.php';

use Dotenv\Dotenv;

Dotenv::createImmutable(__DIR__ . '/..')->load();

$host = $_ENV['DB_HOST'] ?? null;
$port = $_ENV['DB_PORT'] ?? null;
$user = $_ENV['DB_USERNAME'] ?? null;
$password = $_ENV['DB_PASSWORD'] ?? '';
$database = $_ENV['DB_NAME'] ?? null;
if (!$host || !$port || !$user || !$database) {
    throw new RuntimeException('Thiếu cấu hình kết nối cơ sở dữ liệu trong .env.');
}

$pdo = new PDO(
    "mysql:host={$host};port={$port};dbname={$database};charset=utf8mb4",
    $user,
    $password,
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

$columns = $pdo->query('SHOW COLUMNS FROM booking_series')->fetchAll(PDO::FETCH_COLUMN);
if (!in_array('recurrence_type', $columns, true)) {
    $pdo->exec("ALTER TABLE booking_series
        ADD COLUMN recurrence_type ENUM('daily_30','weekdays') NOT NULL DEFAULT 'daily_30'
        AFTER booking_month");
    echo "Added booking_series.recurrence_type\n";
}
if (!in_array('recurrence_weekdays', $columns, true)) {
    $pdo->exec('ALTER TABLE booking_series ADD COLUMN recurrence_weekdays VARCHAR(20) NULL AFTER recurrence_type');
    echo "Added booking_series.recurrence_weekdays\n";
}

echo "Weekday booking migration completed.\n";
