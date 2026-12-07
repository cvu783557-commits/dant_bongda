<?php
/**
 * Tạo bảng giá theo khung giờ cho sân.
 * Chạy: php database/run_pitch_time_prices_migration.php
 * An toàn khi chạy lại: không xóa hoặc sửa dữ liệu hiện có.
 */

require __DIR__ . '/../vendor/autoload.php';

use Dotenv\Dotenv;

try {
    Dotenv::createImmutable(__DIR__ . '/..')->load();

    $host = $_ENV['DB_HOST'] ?? null;
    $port = $_ENV['DB_PORT'] ?? null;
    $user = $_ENV['DB_USERNAME'] ?? null;
    $pass = $_ENV['DB_PASSWORD'] ?? null;
    $dbname = $_ENV['DB_NAME'] ?? null;
    if (!$host || !$port || !$user || !$dbname) {
        throw new RuntimeException('Thiếu cấu hình kết nối cơ sở dữ liệu trong .env.');
    }

    $pdo = new PDO(
        "mysql:host={$host};port={$port};dbname={$dbname};charset=utf8mb4",
        $user,
        $pass,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::MYSQL_ATTR_INIT_COMMAND => 'SET NAMES utf8mb4',
        ]
    );

    if (!$pdo->query("SHOW TABLES LIKE 'pitches'")->fetchColumn()) {
        throw new RuntimeException('Không tìm thấy bảng pitches trong cơ sở dữ liệu.');
    }

    if ($pdo->query("SHOW TABLES LIKE 'pitch_time_prices'")->fetchColumn()) {
        echo "[SKIP] Bảng pitch_time_prices đã tồn tại.\n";
        exit(0);
    }

    $pdo->exec(
        "CREATE TABLE pitch_time_prices (
            id INT PRIMARY KEY AUTO_INCREMENT,
            pitch_id INT NOT NULL,
            start_time TIME NOT NULL,
            end_time TIME NOT NULL,
            weekday_price DECIMAL(12,0) NOT NULL DEFAULT 0,
            weekend_price DECIMAL(12,0) NOT NULL DEFAULT 0,
            UNIQUE KEY uq_pitch_time_price (pitch_id, start_time, end_time),
            INDEX idx_pitch_time_price_pitch (pitch_id),
            CONSTRAINT fk_pitch_time_price_pitch
                FOREIGN KEY (pitch_id) REFERENCES pitches(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    echo "[OK] Đã tạo bảng pitch_time_prices.\n";
} catch (Throwable $e) {
    fwrite(STDERR, "[ERROR] " . $e->getMessage() . "\n");
    exit(1);
}
