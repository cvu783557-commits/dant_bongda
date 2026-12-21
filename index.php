<?php
session_start();
mb_internal_encoding('UTF-8');
header('Content-Type: text/html; charset=utf-8');

require_once "./vendor/autoload.php";

Dotenv\Dotenv::createImmutable(__DIR__)->load();
date_default_timezone_set($_ENV['APP_TIMEZONE'] ?? 'Asia/Ho_Chi_Minh');

$requestMethod = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$scriptDirectory = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
$basePath = rtrim($scriptDirectory, '/.');
if ($basePath !== '' && str_starts_with($requestPath, $basePath . '/')) {
    $requestPath = substr($requestPath, strlen($basePath));
}

// Đồng bộ 2 chiều: mọi POST làm thay đổi dữ liệu (cả phía admin lẫn phía user)
// đều tăng "revision". Mọi trang đang mở (admin lẫn user) đều poll /site-revision
// để tự động tải lại khi phát hiện revision thay đổi.
// Bỏ qua các endpoint xác thực để tránh reload vô ích khi đăng nhập/đăng ký/đăng xuất.
if (
    $requestMethod === 'POST'
    && !preg_match('~^/(admin/)?(login|register|logout|verify-email)(?:/|$)~', $requestPath)
) {
    register_shutdown_function(static function () {
        try {
            $connection = \Doctrine\DBAL\DriverManager::getConnection([
                'user' => $_ENV['DB_USERNAME'],
                'password' => $_ENV['DB_PASSWORD'],
                'dbname' => $_ENV['DB_NAME'],
                'host' => $_ENV['DB_HOST'],
                'driver' => $_ENV['DB_DRIVER'],
                'port' => $_ENV['DB_PORT'],
                'charset' => 'utf8mb4',
                'driverOptions' => [
                    \PDO::MYSQL_ATTR_INIT_COMMAND => 'SET NAMES utf8mb4',
                ],
            ]);

            $updated = $connection->executeStatement(
                'UPDATE site_sync_state SET revision = revision + 1 WHERE id = 1'
            );
            $connection->close();
            if ($updated !== 1) {
                error_log('Không thể đánh dấu dữ liệu trang đã thay đổi: chưa khởi tạo site_sync_state.');
            }
        } catch (\Throwable $e) {
            error_log('Không thể cập nhật phiên bản đồng bộ trang: ' . $e->getMessage());
        }
    });
}

require_once "./routes/web.php";