<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingService;
use eftec\bladeone\BladeOne;

/**
 * Soạn và gửi email thông báo thanh toán (hóa đơn + thông tin đặt sân)
 * cho khách hàng, đồng thời gửi bản sao tới hộp thư quản trị nếu có cấu hình.
 */
class BookingNotifier
{
    private Booking $booking;
    private BookingService $bookingService;
    private Mailer $mailer;
    private BladeOne $blade;

    public function __construct()
    {
        $this->booking = new Booking();
        $this->bookingService = new BookingService();
        $this->mailer = new Mailer();

        $root = dirname(__DIR__, 2);
        $this->blade = new BladeOne($root . '/views', $root . '/storage/compiles', BladeOne::MODE_AUTO);
    }

    public function notifyPaid(int $bookingId, ?string $transactionRef = null, ?string $transactionNo = null): bool
    {
        $booking = $this->booking->find($bookingId);
        if (!$booking) {
            error_log('BookingNotifier: không tìm thấy đơn #' . $bookingId . ' để gửi email.');
            return false;
        }

        $recipients = $this->resolveRecipients($booking, true);
        if (!$recipients) {
            $this->logNoRecipients($bookingId, $booking);
            return false;
        }

        $series = null;
        $seriesRange = null;
        if (!empty($booking['series_id'])) {
            $series = $this->booking->findSeries((int)$booking['series_id']);
            if ($series) {
                $seriesRange = $this->booking->getSeriesDateRange((int)$series['id']);
            }
        }

        $html = $this->blade->run('emails.booking_paid', [
            'booking' => $booking,
            'services' => $this->bookingService->allByBooking($bookingId),
            'series' => $series,
            'seriesRange' => $seriesRange,
            'transactionRef' => $transactionRef,
            'transactionNo' => $transactionNo,
            'paidAt' => date('d/m/Y H:i'),
            'siteName' => $this->siteName(),
            'hotline' => trim((string)($_ENV['CONTACT_PHONE'] ?? '')),
        ]);

        return $this->send(
            $recipients,
            'Xác nhận thanh toán đơn đặt sân ' . bookingCode((int)$booking['id']),
            $html,
            $booking['customer_name'] ?? null,
            $bookingId
        );
    }

    /**
     * Gửi email thông báo khi khách vừa tạo đơn đặt sân (chưa thanh toán).
     * Luôn gửi cho quản trị (MAIL_ADMIN_TO) nếu có cấu hình; thêm email khách nếu hợp lệ.
     */
    public function notifyCreated(int $bookingId): bool
    {
        $booking = $this->booking->find($bookingId);
        if (!$booking) {
            error_log('BookingNotifier: không tìm thấy đơn #' . $bookingId . ' để gửi email.');
            return false;
        }

        $recipients = $this->resolveRecipients($booking, true);
        if (!$recipients) {
            $this->logNoRecipients($bookingId, $booking);
            return false;
        }

        $series = null;
        $seriesRange = null;
        if (!empty($booking['series_id'])) {
            $series = $this->booking->findSeries((int)$booking['series_id']);
            if ($series) {
                $seriesRange = $this->booking->getSeriesDateRange((int)$series['id']);
            }
        }

        $html = $this->blade->run('emails.booking_created', [
            'booking' => $booking,
            'services' => $this->bookingService->allByBooking($bookingId),
            'series' => $series,
            'seriesRange' => $seriesRange,
            'createdAt' => date('d/m/Y H:i'),
            'siteName' => $this->siteName(),
            'hotline' => trim((string)($_ENV['CONTACT_PHONE'] ?? '')),
        ]);

        return $this->send(
            $recipients,
            'Đơn đặt sân mới ' . bookingCode((int)$booking['id']),
            $html,
            $booking['customer_name'] ?? null,
            $bookingId
        );
    }

    /**
     * @param string[] $recipients
     */
    private function send(array $recipients, string $subject, string $html, ?string $customerName, int $bookingId): bool
    {
        if (!$this->mailer->isConfigured()) {
            error_log(
                'BookingNotifier: SMTP chưa được cấu hình (MAIL_HOST/MAIL_FROM_ADDRESS), '
                . 'bỏ qua email thông báo cho đơn #' . $bookingId
            );
            return false;
        }

        $primary = array_shift($recipients);
        $sent = $this->mailer->send($primary, $subject, $html, $customerName, $recipients);
        if (!$sent) {
            error_log(
                'BookingNotifier: gửi email thất bại cho đơn #' . $bookingId
                . ' (người nhận: ' . $primary . ').'
            );
        }

        return $sent;
    }

    private function logNoRecipients(int $bookingId, array $booking): void
    {
        error_log(
            'BookingNotifier: không có email người nhận hợp lệ cho đơn #' . $bookingId
            . ' (khách: ' . ($booking['customer_email'] ?? '<trống>')
            . ', admin: ' . ($_ENV['MAIL_ADMIN_TO'] ?? '<trống>') . ').'
        );
    }

    private function siteName(): string
    {
        return trim((string)($_ENV['MAIL_FROM_NAME'] ?? ($_ENV['APP_NAME'] ?? 'Đặt sân bóng')));
    }

    /**
     * @param bool $includeAdmin  true: luôn ưu tiên thêm MAIL_ADMIN_TO (dành cho thông báo hệ thống).
     * @return string[]
     */
    private function resolveRecipients(array $booking, bool $includeAdmin = true): array
    {
        $recipients = [];

        $customerEmail = trim((string)($booking['customer_email'] ?? ''));
        if ($customerEmail !== '' && filter_var($customerEmail, FILTER_VALIDATE_EMAIL) !== false) {
            $recipients[] = $customerEmail;
        }

        if ($includeAdmin) {
            $adminEmail = trim((string)($_ENV['MAIL_ADMIN_TO'] ?? ''));
            if ($adminEmail !== '' && filter_var($adminEmail, FILTER_VALIDATE_EMAIL) !== false
                && !in_array($adminEmail, $recipients, true)) {
                $recipients[] = $adminEmail;
            }
        }

        return $recipients;
    }
}
