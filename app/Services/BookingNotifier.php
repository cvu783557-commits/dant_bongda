<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingService;
use App\Models\User;
use eftec\bladeone\BladeOne;

/**
 * Soạn và gửi email thông báo đặt sân cho khách hàng.
 *
 * - Email xác nhận đặt cọc được gửi TỰ ĐỘNG sau khi backend đã xác minh thanh toán thành công.
 * - Người nhận được lấy từ tài khoản khách hàng đã đăng ký (bảng users), KHÔNG lấy từ dữ liệu
 *   do trình duyệt gửi lên.
 * - Chống gửi trùng bằng cột bookings.email_sent_at.
 * - Khi gửi lỗi, ghi nhận vào bookings.email_send_error để có thể gửi lại (retryPendingDepositEmails).
 */
class BookingNotifier
{
    /** Số lần thử tối đa cho một đơn trước khi ngừng gửi lại tự động. */
    public const MAX_ATTEMPTS = 5;

    private Booking $booking;
    private BookingService $bookingService;
    private User $user;
    private Mailer $mailer;
    private BladeOne $blade;

    public function __construct()
    {
        $this->booking = new Booking();
        $this->bookingService = new BookingService();
        $this->user = new User();
        $this->mailer = new Mailer();

        $root = dirname(__DIR__, 2);
        $this->blade = new BladeOne($root . '/views', $root . '/storage/compiles', BladeOne::MODE_AUTO);
    }

    /**
     * Gửi email xác nhận ĐÃ ĐẶT CỌC thành công cho khách hàng (kèm bản sao cho quản trị).
     * Idempotent: nếu email đã gửi thành công trước đó thì bỏ qua.
     *
     * @return bool true nếu email đã được gửi (hoặc đã gửi trước đó), false nếu thất bại.
     */
    public function notifyPaid(int $bookingId, ?string $transactionRef = null, ?string $transactionNo = null): bool
    {
        try {
            $booking = $this->booking->find($bookingId);
            if (!$booking) {
                $this->log('Không tìm thấy đơn #' . $bookingId . ' để gửi email xác nhận cọc.');
                return false;
            }

            // Chống gửi trùng: đã gửi thành công rồi thì dừng.
            if (!empty($booking['email_sent_at'])) {
                $this->log('Bỏ qua gửi trùng email cọc cho đơn #' . $bookingId
                    . ' (đã gửi lúc ' . $booking['email_sent_at'] . ').');
                return true;
            }

            // Chỉ gửi khi backend đã xác nhận có tiền cọc/thanh toán.
            if (!in_array($booking['payment_status'], [Booking::PAY_DEPOSIT, Booking::PAY_PARTIAL, Booking::PAY_PAID], true)) {
                $this->log('Không gửi email cọc cho đơn #' . $bookingId
                    . ' vì trạng thái thanh toán là "' . ($booking['payment_status'] ?? '') . '".');
                return false;
            }

            $recipient = $this->resolveCustomerEmail($booking);
            if ($recipient === null) {
                $this->recordFailure($bookingId, 'Không tìm thấy email khách hàng hợp lệ từ tài khoản/đơn đặt.');
                $this->log('Đơn #' . $bookingId . ' không có email người nhận hợp lệ.');
                return false;
            }

            [$series, $seriesRange] = $this->resolveSeries($booking);

            $html = $this->blade->run('emails.booking_paid', [
                'booking' => $booking,
                'services' => $this->bookingService->allByBooking($bookingId),
                'series' => $series,
                'seriesRange' => $seriesRange,
                'transactionRef' => $transactionRef,
                'transactionNo' => $transactionNo,
                'paidAt' => date('d/m/Y H:i'),
                'siteName' => $this->siteName(),
                'hotline' => $this->hotline(),
            ]);

            return $this->dispatch(
                $recipient,
                'Xác nhận đặt sân bóng thành công - ' . bookingCode((int)$booking['id']),
                $html,
                (string)($booking['customer_name'] ?? ''),
                $bookingId
            );
        } catch (\Throwable $e) {
            $this->log('Lỗi gửi email cọc cho đơn #' . $bookingId . ': ' . $e->getMessage());
            $this->recordFailure($bookingId, $e->getMessage());
            return false;
        }
    }

    /**
     * Gửi email thông báo đơn đặt sân mới cho khách hàng và quản trị nếu có cấu hình.
     */
    public function notifyCreated(int $bookingId): bool
    {
        try {
            $booking = $this->booking->find($bookingId);
            if (!$booking) {
                $this->log('Không tìm thấy đơn #' . $bookingId . ' để gửi email đơn mới.');
                return false;
            }

            [$series, $seriesRange] = $this->resolveSeries($booking);
            $customerEmail = $this->resolveCustomerEmail($booking);
            $isCustomerNotification = $customerEmail !== null;

            $html = $this->blade->run('emails.booking_created', [
                'booking' => $booking,
                'services' => $this->bookingService->allByBooking($bookingId),
                'series' => $series,
                'seriesRange' => $seriesRange,
                'createdAt' => date('d/m/Y H:i'),
                'siteName' => $this->siteName(),
                'hotline' => $this->hotline(),
                'isCustomerNotification' => $isCustomerNotification,
                'bookingStatusLabel' => Booking::getBookingStatuses()[$booking['status'] ?? ''] ?? '',
            ]);

            $recipient = $customerEmail ?? $this->adminRecipient();
            if ($recipient === null) {
                $this->log('Đơn #' . $bookingId . ': không có người nhận cho email đơn mới.');
                return false;
            }

            return $this->dispatch(
                $recipient,
                ($isCustomerNotification ? 'Đã tiếp nhận yêu cầu đặt sân ' : 'Đơn đặt sân mới ')
                    . bookingCode((int)$booking['id']),
                $html,
                (string)($booking['customer_name'] ?? ''),
                $bookingId,
                [],
                false
            );
        } catch (\Throwable $e) {
            $this->log('Lỗi gửi email đơn mới #' . $bookingId . ': ' . $e->getMessage());
            return false;
        }
    }

    public function notifyStatusChanged(int $bookingId, string $status, ?string $reason = null): bool
    {
        try {
            $booking = $this->booking->find($bookingId);
            if (!$booking) {
                $this->log('Không tìm thấy đơn #' . $bookingId . ' để gửi email cập nhật trạng thái.');
                return false;
            }

            $statusLabels = Booking::getBookingStatuses();
            $statusMessages = [
                Booking::STATUS_CONFIRMED => 'Đơn đặt sân của bạn đã được quản lý xác nhận.',
                Booking::STATUS_COMPLETED => 'Lượt đặt sân của bạn đã hoàn thành. Cảm ơn bạn đã sử dụng dịch vụ.',
                Booking::STATUS_CANCELLED => 'Đơn đặt sân của bạn đã được hủy.',
            ];
            if (!isset($statusLabels[$status], $statusMessages[$status])) {
                $this->log('Trạng thái không hỗ trợ gửi email cho đơn #' . $bookingId . '.');
                return false;
            }

            $recipient = $this->resolveCustomerEmail($booking);
            if ($recipient === null) {
                $this->log('Đơn #' . $bookingId . ' không có email khách hàng hợp lệ để gửi cập nhật trạng thái.');
                return false;
            }

            $statusReason = $status === Booking::STATUS_CANCELLED ? trim((string)$reason) : '';
            $qrPayload = null;
            $qrImageUrl = null;
            $qrAttachments = [];
            if ($status === Booking::STATUS_CONFIRMED) {
                $creatorId = (int)($booking['created_by'] ?? 0);
                $checkInToken = null;
                if ($creatorId > 0) {
                    $checkInToken = $this->booking->getOrCreateCheckInToken(
                        (int)$booking['id'],
                        $creatorId
                    );
                }

                if ($checkInToken !== null) {
                    $qrPayload = 'BALL247-CHECKIN:' . $checkInToken;
                    $cid = 'ball247-checkin-' . (int)$booking['id'];
                    $qrImageUrl = 'cid:' . $cid;
                    $qrAttachment = $this->downloadQrAttachment($qrPayload, $cid);
                    if ($qrAttachment !== null) {
                        $qrAttachments[] = $qrAttachment;
                    } else {
                        $qrImageUrl = null;
                    }
                }
            }

            $html = $this->blade->run('emails.booking_status_changed', [
                'booking' => $booking,
                'statusLabel' => $statusLabels[$status],
                'statusMessage' => $statusMessages[$status],
                'reason' => $statusReason,
                'qrPayload' => $qrPayload,
                'qrImageUrl' => $qrImageUrl,
                'siteName' => $this->siteName(),
                'hotline' => $this->hotline(),
            ]);

            return $this->dispatch(
                $recipient,
                'Cập nhật đơn đặt sân ' . bookingCode((int)$booking['id']) . ': ' . $statusLabels[$status],
                $html,
                (string)($booking['customer_name'] ?? ''),
                $bookingId,
                [],
                false,
                $qrAttachments
            );
        } catch (\Throwable $e) {
            $this->log('Lỗi gửi email cập nhật trạng thái đơn #' . $bookingId . ': ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Gửi lại các email xác nhận cọc còn thiếu (dùng cho cron / thủ công).
     *
     * @return array{total:int,sent:int,failed:int}
     */
    public function retryPendingDepositEmails(int $limit = 30): array
    {
        $ids = $this->booking->findPendingDepositEmailIds($limit, self::MAX_ATTEMPTS);
        $sent = 0;
        $failed = 0;

        foreach ($ids as $id) {
            if ($this->notifyPaid($id)) {
                $sent++;
            } else {
                $failed++;
            }
        }

        return ['total' => count($ids), 'sent' => $sent, 'failed' => $failed];
    }

    /**
     * Xác định email người nhận từ tài khoản khách hàng đã đăng ký.
     * Ưu tiên tài khoản tạo đơn (users) nếu là khách hàng; nếu không, dùng email của hồ sơ khách.
     */
    private function resolveCustomerEmail(array $booking): ?string
    {
        $creatorId = (int)($booking['created_by'] ?? 0);
        if ($creatorId > 0) {
            $creator = $this->user->find($creatorId);
            if ($creator && ($creator['role'] ?? '') === 'USER') {
                $email = trim((string)($creator['email'] ?? ''));
                if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) !== false) {
                    return $email;
                }
            }
        }

        $customerEmail = trim((string)($booking['customer_email'] ?? ''));
        if ($customerEmail !== '' && filter_var($customerEmail, FILTER_VALIDATE_EMAIL) !== false) {
            return $customerEmail;
        }

        return null;
    }

    private function adminRecipient(): ?string
    {
        $adminEmail = trim((string)($_ENV['MAIL_ADMIN_TO'] ?? ''));
        return ($adminEmail !== '' && filter_var($adminEmail, FILTER_VALIDATE_EMAIL) !== false)
            ? $adminEmail
            : null;
    }

    /**
     * @return array{0:?array,1:?array}  [series, seriesRange]
     */
    private function resolveSeries(array $booking): array
    {
        if (empty($booking['series_id'])) {
            return [null, null];
        }
        $series = $this->booking->findSeries((int)$booking['series_id']);
        $range = $series ? $this->booking->getSeriesDateRange((int)$series['id']) : null;

        return [$series, $range];
    }

    /**
     * Thực thi gửi và cập nhật trạng thái gửi (email_sent_at / email_send_error) trong DB.
     *
     * @param string[] $cc
     */
    private function downloadQrAttachment(string $payload, string $cid): ?array
    {
        $url = 'https://api.qrserver.com/v1/create-qr-code/'
            . '?size=400x400&format=png&margin=12&data=' . rawurlencode($payload);
        $context = stream_context_create([
            'http' => [
                'method' => 'GET',
                'timeout' => 5,
                'header' => "Accept: image/png\r\nUser-Agent: Ball247-App\r\n",
            ],
        ]);
        $bytes = @file_get_contents($url, false, $context);
        if (!is_string($bytes) || strlen($bytes) < 100
            || substr($bytes, 0, 8) !== "\x89PNG\r\n\x1a\n") {
            $this->log('Không tải được ảnh QR check-in để nhúng vào email.');
            return null;
        }

        return [
            'filename' => 'checkin-' . substr($cid, strlen('ball247-checkin-')) . '.png',
            'cid' => $cid,
            'mime' => 'image/png',
            'content' => $bytes,
        ];
    }

    private function dispatch(
        string $recipient,
        string $subject,
        string $html,
        string $customerName,
        int $bookingId,
        array $cc = [],
        bool $trackDeposit = true,
        array $attachments = []
    ): bool {
        $admin = $this->adminRecipient();
        if ($admin !== null && strcasecmp($admin, $recipient) !== 0) {
            $cc[] = $admin;
        }

        $result = $this->mailer->send(
            $recipient,
            $subject,
            $html,
            $customerName !== '' ? $customerName : null,
            $cc,
            $this->replyTo(),
            $attachments
        );

        if ($result['success']) {
            if ($trackDeposit) {
                $this->booking->markDepositEmailSent($bookingId);
            }
            return true;
        }

        $error = (string)($result['error'] ?? 'Lỗi không xác định khi gửi email');
        $this->log('Gửi email đơn #' . $bookingId . ' thất bại (người nhận: ' . $recipient . '): ' . $error);
        if ($trackDeposit) {
            $this->recordFailure($bookingId, $error);
        }

        return false;
    }

    private function recordFailure(int $bookingId, string $error): void
    {
        try {
            $this->booking->markDepositEmailFailed($bookingId, $error);
        } catch (\Throwable $e) {
            $this->log('Không ghi được lỗi email cho đơn #' . $bookingId . ': ' . $e->getMessage());
        }
    }

    private function siteName(): string
    {
        return trim((string)($_ENV['MAIL_FROM_NAME'] ?? ($_ENV['APP_NAME'] ?? 'Đặt sân bóng')));
    }

    private function hotline(): string
    {
        return trim((string)($_ENV['CONTACT_PHONE'] ?? ''));
    }

    private function replyTo(): ?string
    {
        $from = trim((string)($_ENV['MAIL_FROM_ADDRESS'] ?? ''));
        if ($from === '') {
            $from = trim((string)($_ENV['MAIL_USERNAME'] ?? ''));
        }

        return ($from !== '' && filter_var($from, FILTER_VALIDATE_EMAIL) !== false) ? $from : null;
    }

    private function log(string $message): void
    {
        error_log('BookingNotifier: ' . $message);
    }
}
