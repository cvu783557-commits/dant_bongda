<?php

require __DIR__ . '/../vendor/autoload.php';

use Dotenv\Dotenv;

/**
 * Bổ sung các cột phục vụ gửi email xác nhận đặt cọc vào bảng bookings:
 *  - email_sent_at       : thời điểm gửi email thành công (dùng để chống gửi trùng)
 *  - email_send_error    : thông báo lỗi gần nhất khi gửi thất bại
 *  - email_send_attempts : số lần đã thử gửi (phục vụ gửi lại có giới hạn)
 *
 * Script chạy lại nhiều lần vẫn an toàn (idempotent).
 */
try {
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

    $columns = [
        'email_sent_at'       => 'ALTER TABLE bookings ADD COLUMN email_sent_at DATETIME NULL',
        'email_send_error'    => 'ALTER TABLE bookings ADD COLUMN email_send_error VARCHAR(500) NULL',
        'email_send_attempts' => 'ALTER TABLE bookings ADD COLUMN email_send_attempts INT NOT NULL DEFAULT 0',
    ];

    $existing = $pdo->query(
        "SELECT COLUMN_NAME FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'bookings'"
    )->fetchAll(PDO::FETCH_COLUMN);
    $existing = array_map('strtolower', $existing);

    foreach ($columns as $name => $ddl) {
        if (in_array(strtolower($name), $existing, true)) {
            echo "[SKIP] Cột bookings.{$name} đã tồn tại\n";
            continue;
        }
        $pdo->exec($ddl);
        echo "[OK] Đã thêm cột bookings.{$name}\n";
    }

    // Chỉ mục hỗ trợ truy vấn các đơn cần gửi lại email.
    $hasIndex = (int)$pdo->query(
        "SELECT COUNT(*) FROM information_schema.STATISTICS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'bookings'
           AND INDEX_NAME = 'idx_bookings_email_sent'"
    )->fetchColumn();
    if ($hasIndex === 0) {
        $pdo->exec("ALTER TABLE bookings ADD INDEX idx_bookings_email_sent (email_sent_at, payment_status)");
        echo "[OK] Đã thêm chỉ mục idx_bookings_email_sent\n";
    } else {
        echo "[SKIP] Chỉ mục idx_bookings_email_sent đã tồn tại\n";
    }

    echo "Hoàn tất migration gửi email xác nhận đặt cọc cho {$database}.\n";
} catch (Throwable $e) {
    fwrite(STDERR, "[ERROR] " . $e->getMessage() . "\n");
    exit(1);
}
