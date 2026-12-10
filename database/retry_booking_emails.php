<?php

require __DIR__ . '/../vendor/autoload.php';

use App\Services\BookingNotifier;
use Dotenv\Dotenv;

/**
 * Gửi lại các email xác nhận đặt cọc còn thiếu (thất bại trước đó).
 *
 * Chạy thủ công:
 *   php database/retry_booking_emails.php
 *
 * Chạy định kỳ (Windows Task Scheduler / cron):
 *   php C:\laragon\www\fb9\dant_bongda\database\retry_booking_emails.php
 *
 * Chỉ gửi cho các đơn đã có trạng thái thanh toán (cọc/một phần/đủ) nhưng
 * email chưa gửi thành công và chưa vượt quá số lần thử. Không đụng tới
 * trạng thái thanh toán.
 */
try {
    Dotenv::createImmutable(__DIR__ . '/..')->load();
    date_default_timezone_set($_ENV['APP_TIMEZONE'] ?? 'Asia/Ho_Chi_Minh');

    $limit = isset($argv[1]) && ctype_digit((string)$argv[1]) ? (int)$argv[1] : 30;

    $result = (new BookingNotifier())->retryPendingDepositEmails($limit);

    echo "[OK] Tổng: {$result['total']} - Đã gửi: {$result['sent']} - Thất bại: {$result['failed']}\n";
} catch (Throwable $e) {
    fwrite(STDERR, "[ERROR] " . $e->getMessage() . "\n");
    exit(1);
}
