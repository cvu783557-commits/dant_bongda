<?php
require __DIR__ . '/../vendor/autoload.php';

use Dotenv\Dotenv;

Dotenv::createImmutable(__DIR__ . '/..')->load();

$host = $_ENV['DB_HOST'];
$port = $_ENV['DB_PORT'];
$user = $_ENV['DB_USERNAME'];
$pass = $_ENV['DB_PASSWORD'];
$dbname = $_ENV['DB_NAME'];

try {
    $pdo = new PDO(
        "mysql:host={$host};port={$port};dbname={$dbname};charset=utf8mb4",
        $user,
        $pass,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::MYSQL_ATTR_INIT_COMMAND => 'SET NAMES utf8mb4',
        ]
    );

    $pdo->exec("CREATE TABLE IF NOT EXISTS site_policies (
        id TINYINT UNSIGNED NOT NULL PRIMARY KEY,
        title VARCHAR(150) NOT NULL,
        content MEDIUMTEXT NOT NULL,
        updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $pdo->exec("INSERT IGNORE INTO site_policies (id, title, content)
        VALUES (1, 'Chính sách đặt sân', 'Nội dung chính sách sẽ được cập nhật. Vui lòng liên hệ với chúng tôi nếu cần hỗ trợ.')");

    echo "Migration chính sách hoàn tất.\n";
} catch (PDOException $e) {
    fwrite(STDERR, "Lỗi migration chính sách: " . $e->getMessage() . "\n");
    exit(1);
}
