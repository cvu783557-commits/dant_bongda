<?php

namespace App\Models;

use App\Model;

class Booking extends Model
{
    protected $table = 'bookings';

    const STATUS_PENDING     = 'pending';
    const STATUS_CONFIRMED   = 'confirmed';
    const STATUS_IN_PROGRESS = 'in_progress';
    const STATUS_COMPLETED   = 'completed';
    const STATUS_CANCELLED   = 'cancelled';

    const PAY_UNPAID    = 'unpaid';
    const PAY_DEPOSIT   = 'deposit';
    const PAY_PARTIAL   = 'partial';
    const PAY_PAID      = 'paid';

    const MIN_OPERATING_HOUR = '00:00:00';
    const MAX_OPERATING_HOUR = '24:00:00';

    public static function getBookingStatuses()
    {
        return [
            self::STATUS_PENDING     => 'Chờ xác nhận',
            self::STATUS_CONFIRMED   => 'Đã xác nhận',
            self::STATUS_IN_PROGRESS => 'Đang sử dụng',
            self::STATUS_COMPLETED   => 'Đã hoàn thành',
            self::STATUS_CANCELLED   => 'Đã hủy',
        ];
    }

    public static function getBookingStatusColor($status)
    {
        return match ($status) {
            self::STATUS_PENDING     => 'warning',
            self::STATUS_CONFIRMED   => 'primary',
            self::STATUS_IN_PROGRESS => 'info',
            self::STATUS_COMPLETED   => 'success',
            self::STATUS_CANCELLED   => 'danger',
            default                   => 'secondary',
        };
    }

    public static function getPaymentStatuses()
    {
        return [
            self::PAY_UNPAID  => 'Chưa thanh toán',
            self::PAY_DEPOSIT => 'Đã đặt cọc',
            self::PAY_PARTIAL => 'Thanh toán một phần',
            self::PAY_PAID    => 'Đã thanh toán đủ',
        ];
    }

    public static function getPaymentStatusColor($st)
    {
        return match ($st) {
            self::PAY_UNPAID  => 'danger',
            self::PAY_DEPOSIT => 'warning',
            self::PAY_PARTIAL => 'info',
            self::PAY_PAID    => 'success',
            default            => 'secondary',
        };
    }

    public static function getPaymentMethods()
    {
        return [
            'cash'    => 'Tiền mặt',
            'banking' => 'Chuyển khoản ngân hàng',
            'momo'    => 'Ví MoMo',
            'zalo'    => 'ZaloPay',
            'vnpay'   => 'VNPay',
            'other'   => 'Khác',
        ];
    }

    public static function formatWeekdayList(?string $weekdays): array
    {
        $labels = [
            1 => 'Thứ 2',
            2 => 'Thứ 3',
            3 => 'Thứ 4',
            4 => 'Thứ 5',
            5 => 'Thứ 6',
            6 => 'Thứ 7',
            7 => 'Chủ nhật',
        ];
        $days = array_filter(
            array_map('intval', explode(',', (string)$weekdays)),
            static fn ($day) => isset($labels[$day])
        );
        $days = array_values(array_unique($days));
        sort($days);

        return array_map(static fn ($day) => $labels[$day], $days);
    }

    public static function formatWeekdayTimeSlots(array $weekdayTimeSlots): array
    {
        $weekdayLabels = [
            1 => 'Thứ 2',
            2 => 'Thứ 3',
            3 => 'Thứ 4',
            4 => 'Thứ 5',
            5 => 'Thứ 6',
            6 => 'Thứ 7',
            7 => 'Chủ nhật',
        ];
        ksort($weekdayTimeSlots);
        $formatted = [];
        foreach ($weekdayTimeSlots as $weekday => $timeRanges) {
            $weekday = (int)$weekday;
            if (!isset($weekdayLabels[$weekday]) || !is_array($timeRanges) || !$timeRanges) {
                continue;
            }
            $timeRanges = array_values(array_unique(array_filter($timeRanges, 'is_string')));
            if ($timeRanges) {
                $formatted[] = $weekdayLabels[$weekday] . ': ' . implode(', ', $timeRanges);
            }
        }

        return $formatted;
    }

    public static function calcPaymentStatus($total, $deposit, $paid)
    {
        $total   = (float)$total;
        $deposit = (float)$deposit;
        $paid    = (float)$paid;
        if ($total <= 0) return self::PAY_UNPAID;
        if ($paid >= $total) return self::PAY_PAID;
        if ($deposit > 0 && $paid >= $deposit && $paid <= $deposit + 0.0001) return self::PAY_DEPOSIT;
        if ($paid > 0 && $paid < $total) return self::PAY_PARTIAL;
        return self::PAY_UNPAID;
    }

    public static function calcHoursDiff($startTime, $endTime)
    {
        $s = strtotime("2000-01-01 $startTime");
        $e = strtotime("2000-01-01 $endTime");
        if ($e <= $s) return 0;
        return round(($e - $s) / 3600, 2);
    }

    public static function calcRemaining($total, $paid)
    {
        $remain = (float)$total - (float)$paid;
        return $remain < 0 ? 0 : $remain;
    }

    private function buildBaseQuery()
    {
        return "SELECT b.*,
                       c.name  AS customer_name,
                       c.phone AS customer_phone,
                       c.email AS customer_email,
                       p.name  AS pitch_name,
                       p.type  AS pitch_type,
                       p.address AS pitch_address,
                       p.price_per_hour,
                       u.full_name AS creator_name
                FROM {$this->table} b
                LEFT JOIN customers c ON c.id = b.customer_id
                LEFT JOIN pitches   p ON p.id = b.pitch_id
                LEFT JOIN users     u ON u.id = b.created_by
                WHERE 1=1";
    }

    public function all($filters = [])
    {
        $sql    = $this->buildBaseQuery();
        $params = [];

        if (!empty($filters['q'])) {
            $q = '%' . trim($filters['q']) . '%';
            $sql .= " AND (
                CAST(b.id AS CHAR) LIKE ? OR
                c.name LIKE ? OR
                c.phone LIKE ?
            )";
            $params[] = $q;
            $params[] = $q;
            $params[] = $q;
        }

        if (!empty($filters['status'])) {
            $sql .= " AND b.status = ?";
            $params[] = $filters['status'];
        }

        if (!empty($filters['payment_status'])) {
            $sql .= " AND b.payment_status = ?";
            $params[] = $filters['payment_status'];
        }

        if (!empty($filters['pitch_id'])) {
            $sql .= " AND b.pitch_id = ?";
            $params[] = $filters['pitch_id'];
        }

        if (!empty($filters['booking_date'])) {
            $sql .= " AND b.booking_date = ?";
            $params[] = $filters['booking_date'];
        } else {
            if (!empty($filters['from_date'])) {
                $sql .= " AND b.booking_date >= ?";
                $params[] = $filters['from_date'];
            }
            if (!empty($filters['to_date'])) {
                $sql .= " AND b.booking_date <= ?";
                $params[] = $filters['to_date'];
            }
        }

        $sql .= " ORDER BY b.booking_date DESC, b.start_time DESC, b.id DESC";

        return $this->connection->executeQuery($sql, $params)->fetchAllAssociative();
    }

    public function find($id)
    {
        $sql    = $this->buildBaseQuery() . " AND b.id = ? LIMIT 1";
        return $this->connection->executeQuery($sql, [$id])->fetchAssociative();
    }

    public function getByPitchAndDate($pitchId, $date, $includeCancelled = false, $courtNumber = null)
    {
        $sql = $this->buildBaseQuery() . " AND b.pitch_id = ? AND b.booking_date = ?";
        $params = [$pitchId, $date];
        if ($courtNumber !== null) {
            $sql .= " AND b.court_number = ?";
            $params[] = (int)$courtNumber;
        }
        if (!$includeCancelled) {
            $sql .= " AND b.status <> ?";
            $params[] = self::STATUS_CANCELLED;
        }
        $sql .= " ORDER BY b.start_time ASC";
        return $this->connection->executeQuery($sql, $params)->fetchAllAssociative();
    }

    private function timeToSeconds(string $time): int
    {
        $parts = array_map('intval', explode(':', $time));
        return ($parts[0] * 3600) + (($parts[1] ?? 0) * 60) + ($parts[2] ?? 0);
    }

    private function extensionQuote(array $booking, int $minutes = 60): array
    {
        if ($booking['status'] !== self::STATUS_IN_PROGRESS
            || $booking['booking_date'] !== date('Y-m-d')) {
            return ['success' => false, 'error' => 'Chỉ có thể thêm giờ cho đơn đang sử dụng trong hôm nay.'];
        }
        if ($minutes < 30 || $minutes > 120 || $minutes % 30 !== 0) {
            return ['success' => false, 'error' => 'Chỉ có thể thêm từ 30 phút đến 2 tiếng và theo bước 30 phút.'];
        }

        $startTime = $booking['end_time'];
        $startSeconds = $this->timeToSeconds($startTime);
        $extensionSeconds = $minutes * 60;
        $endSeconds = $startSeconds + $extensionSeconds;
        if ($endSeconds >= 86400) {
            return ['success' => false, 'error' => 'Không thể gia hạn vượt quá ngày hoạt động hiện tại.'];
        }

        $endTime = sprintf(
            '%02d:%02d:%02d',
            intdiv($endSeconds, 3600),
            intdiv($endSeconds % 3600, 60),
            $endSeconds % 60
        );
        $openingSeconds = $this->timeToSeconds($booking['opening_time']);
        $closingSeconds = substr($booking['closing_time'], 0, 5) === '00:00'
            ? 86400
            : $this->timeToSeconds($booking['closing_time']);
        if ($closingSeconds < $openingSeconds) {
            $closingSeconds += 86400;
        }
        if ($startSeconds < $openingSeconds || $endSeconds > $closingSeconds) {
            return ['success' => false, 'error' => 'Khung giờ gia hạn vượt quá giờ hoạt động của sân.'];
        }

        $overlap = $this->checkOverlap(
            (int)$booking['pitch_id'],
            $booking['booking_date'],
            $startTime,
            $endTime,
            (int)$booking['id'],
            (int)$booking['court_number']
        );
        if ($overlap) {
            return [
                'success' => false,
                'error' => 'Sân số ' . (int)$booking['court_number']
                    . ' đã có lịch từ ' . substr($overlap['start_time'], 0, 5)
                    . ' đến ' . substr($overlap['end_time'], 0, 5) . '. Không thể gia hạn.',
            ];
        }

        $lock = $this->checkPitchLockOverlap(
            (int)$booking['pitch_id'],
            $booking['booking_date'],
            $startTime,
            $endTime,
            (int)$booking['court_number']
        );
        if ($lock) {
            return ['success' => false, 'error' => 'Khung giờ gia hạn đang bị khóa: ' . ($lock['reason'] ?: 'Bảo trì/Sự kiện') . '.'];
        }

        $prices = $this->connection->executeQuery(
            'SELECT start_time, end_time, weekday_price, weekend_price
             FROM pitch_time_prices WHERE pitch_id = ? ORDER BY start_time ASC',
            [(int)$booking['pitch_id']]
        )->fetchAllAssociative();

        if (!$prices) {
            $amount = ((float)$booking['price_per_hour'] * $minutes) / 60;
        } else {
            $isWeekend = in_array((int)date('N', strtotime($booking['booking_date'])), [6, 7], true);
            $coveredSeconds = 0;
            $amount = 0.0;
            foreach ($prices as $price) {
                $priceStart = $this->timeToSeconds($price['start_time']);
                $priceEnd = $this->timeToSeconds($price['end_time']);
                if (substr($price['end_time'], 0, 5) === '00:00') {
                    $priceEnd = 86400;
                }
                if ($priceEnd <= $priceStart) {
                    $priceEnd += 86400;
                }
                $overlapStart = max($startSeconds, $priceStart);
                $overlapEnd = min($endSeconds, $priceEnd);
                if ($overlapEnd <= $overlapStart) {
                    continue;
                }
                    $coveredSeconds += $overlapEnd - $overlapStart;
                $rate = (float)($isWeekend ? $price['weekend_price'] : $price['weekday_price']);
                $amount += (($overlapEnd - $overlapStart) / 3600) * $rate;
            }
                if ($coveredSeconds !== $extensionSeconds) {
                return ['success' => false, 'error' => 'Chưa cấu hình giá cho toàn bộ khung giờ gia hạn.'];
            }
        }

        return [
            'success' => true,
            'start_time' => $startTime,
            'end_time' => $endTime,
            'amount' => round($amount),
        ];
    }

    public function getExtensionQuote(int $bookingId, int $minutes = 60): array
    {
        $booking = $this->connection->executeQuery(
            "SELECT b.*, p.opening_time, p.closing_time, p.price_per_hour
             FROM {$this->table} b
             INNER JOIN pitches p ON p.id = b.pitch_id
             WHERE b.id = ? LIMIT 1",
            [$bookingId]
        )->fetchAssociative();
        if (!$booking) {
            return ['success' => false, 'error' => 'Đơn đặt sân không tồn tại.'];
        }
        return $this->extensionQuote($booking, $minutes);
    }

    public function getTransferExtensionQuote(int $bookingId, int $targetPitchId, int $targetCourtNumber, int $minutes): array
    {
        $booking = $this->connection->executeQuery(
            "SELECT b.*, source.type AS pitch_type,
                    target.id AS target_pitch_id, target.type AS target_type,
                    target.opening_time AS target_opening_time,
                    target.closing_time AS target_closing_time,
                    target.price_per_hour AS target_price_per_hour
             FROM {$this->table} b
             INNER JOIN pitches source ON source.id = b.pitch_id
             INNER JOIN pitches target ON target.id = ?
             WHERE b.id = ? AND target.status = 'active'
             LIMIT 1",
            [$targetPitchId, $bookingId]
        )->fetchAssociative();
        if (!$booking) {
            return ['success' => false, 'error' => 'Không tìm thấy sân chuyển đến.'];
        }
        if ((int)$booking['pitch_type'] !== (int)$booking['target_type']) {
            return ['success' => false, 'error' => 'Sân chuyển đến không cùng loại.'];
        }

        $targetCourtNumber = max(1, $targetCourtNumber);
        $fieldCount = (int)$this->connection->executeQuery(
            'SELECT field_count FROM pitches WHERE id = ?',
            [$targetPitchId]
        )->fetchOne();
        if ($targetCourtNumber > max(1, $fieldCount)) {
            return ['success' => false, 'error' => 'Sân con chuyển đến không tồn tại.'];
        }

        $booking['pitch_id'] = $targetPitchId;
        $booking['court_number'] = $targetCourtNumber;
        $booking['opening_time'] = $booking['target_opening_time'];
        $booking['closing_time'] = $booking['target_closing_time'];
        $booking['price_per_hour'] = $booking['target_price_per_hour'];
        $quote = $this->extensionQuote($booking, $minutes);
        if (!$quote['success']) {
            return $quote;
        }

        $overlap = $this->checkOverlap(
            $targetPitchId,
            $booking['booking_date'],
            $booking['start_time'],
            $quote['end_time'],
            $bookingId,
            $targetCourtNumber
        );
        if ($overlap) {
            return ['success' => false, 'error' => 'Sân chuyển đến đã có lịch trong khoảng thời gian này.'];
        }

        $lock = $this->checkPitchLockOverlap(
            $targetPitchId,
            $booking['booking_date'],
            $booking['start_time'],
            $quote['end_time'],
            $targetCourtNumber
        );
        if ($lock) {
            return ['success' => false, 'error' => 'Sân chuyển đến đang bị khóa trong khoảng thời gian này.'];
        }

        return $quote;
    }

    public function transferAndExtendActiveBooking(int $bookingId, int $targetPitchId, int $targetCourtNumber, int $adminId, int $minutes = 60): array
    {
        try {
            $this->connection->beginTransaction();

            $booking = $this->connection->executeQuery(
                "SELECT b.*, p.opening_time, p.closing_time, p.price_per_hour, p.type AS pitch_type
                 FROM {$this->table} b
                 INNER JOIN pitches p ON p.id = b.pitch_id
                 WHERE b.id = ? FOR UPDATE",
                [$bookingId]
            )->fetchAssociative();
            if (!$booking) {
                $this->connection->rollBack();
                return ['success' => false, 'error' => 'Đơn đặt sân không tồn tại.'];
            }
            if ($booking['status'] !== self::STATUS_IN_PROGRESS) {
                $this->connection->rollBack();
                return ['success' => false, 'error' => 'Chỉ có thể chuyển sân cho khách đang sử dụng.'];
            }

            $target = $this->connection->executeQuery(
                "SELECT id, name, type, opening_time, closing_time, price_per_hour
                 FROM pitches
                 WHERE id = ? AND status = 'active' FOR UPDATE",
                [$targetPitchId]
            )->fetchAssociative();
            if (!$target) {
                $this->connection->rollBack();
                return ['success' => false, 'error' => 'Sân chuyển đến không tồn tại hoặc không đang hoạt động.'];
            }
            if ((int)$target['type'] !== (int)$booking['pitch_type']) {
                $this->connection->rollBack();
                return ['success' => false, 'error' => 'Chỉ được chuyển sang sân cùng loại.'];
            }
            $targetCourtNumber = max(1, $targetCourtNumber);
            $fieldCount = (int)$this->connection->executeQuery(
                'SELECT field_count FROM pitches WHERE id = ?',
                [$targetPitchId]
            )->fetchOne();
            if ($fieldCount < 1) {
                $fieldCount = 1;
            }
            if ($targetCourtNumber > $fieldCount) {
                $this->connection->rollBack();
                return ['success' => false, 'error' => 'Sân con chuyển đến không tồn tại.'];
            }

            $targetBooking = $booking;
            $targetBooking['pitch_id'] = $targetPitchId;
            $targetBooking['court_number'] = $targetCourtNumber;
            $targetBooking['opening_time'] = $target['opening_time'];
            $targetBooking['closing_time'] = $target['closing_time'];
            $targetBooking['price_per_hour'] = $target['price_per_hour'];

            $quote = $this->extensionQuote($targetBooking, $minutes);
            if (!$quote['success']) {
                $this->connection->rollBack();
                return $quote;
            }

            $overlap = $this->checkOverlap(
                $targetPitchId,
                $booking['booking_date'],
                $booking['start_time'],
                $quote['end_time'],
                $bookingId,
                $targetCourtNumber
            );
            if ($overlap) {
                $this->connection->rollBack();
                return [
                    'success' => false,
                    'error' => 'Sân con chuyển đến đã có lịch trong khoảng thời gian này.',
                ];
            }

            $lock = $this->checkPitchLockOverlap(
                $targetPitchId,
                $booking['booking_date'],
                $booking['start_time'],
                $quote['end_time'],
                $targetCourtNumber
            );
            if ($lock) {
                $this->connection->rollBack();
                return [
                    'success' => false,
                    'error' => 'Sân con chuyển đến đang bị khóa: ' . ($lock['reason'] ?: 'Bảo trì/Sự kiện') . '.',
                ];
            }

            $newTotal = (float)$booking['total_price'] + (float)$quote['amount'];
            $paymentStatus = self::calcPaymentStatus(
                $newTotal,
                (float)$booking['deposit'],
                (float)$booking['paid_amount']
            );
            $this->connection->executeStatement(
                "UPDATE {$this->table}
                 SET pitch_id = ?, court_number = ?, end_time = ?, total_price = ?, payment_status = ?, updated_at = NOW()
                 WHERE id = ? AND status = ?",
                [
                    $targetPitchId,
                    $targetCourtNumber,
                    $quote['end_time'],
                    $newTotal,
                    $paymentStatus,
                    $bookingId,
                    self::STATUS_IN_PROGRESS,
                ]
            );
            $this->connection->insert('booking_extensions', [
                'booking_id' => $bookingId,
                'start_time' => $quote['start_time'],
                'end_time' => $quote['end_time'],
                'amount' => $quote['amount'],
                'recorded_by' => $adminId,
                'created_at' => date('Y-m-d H:i:s'),
            ]);
            $this->connection->commit();

            return array_merge($quote, [
                'pitch_name' => $target['name'],
                'court_number' => $targetCourtNumber,
            ]);
        } catch (\Throwable $e) {
            if ($this->connection->isTransactionActive()) {
                $this->connection->rollBack();
            }
            error_log('Transferring and extending active booking #' . $bookingId . ' failed: ' . $e->getMessage());
            return ['success' => false, 'error' => 'Không thể chuyển sân và gia hạn. Vui lòng thử lại.'];
        }
    }

    public function extendActiveBooking(int $bookingId, int $adminId, int $minutes = 60): array
    {
        try {
            $bookingIdentity = $this->connection->executeQuery(
                "SELECT pitch_id FROM {$this->table} WHERE id = ?",
                [$bookingId]
            )->fetchAssociative();
            if (!$bookingIdentity) {
                $this->connection->rollBack();
                return ['success' => false, 'error' => 'Đơn đặt sân không tồn tại.'];
            }

            $this->connection->beginTransaction();
            $pitchId = (int)$bookingIdentity['pitch_id'];
            $this->connection->executeQuery(
                'SELECT id FROM pitches WHERE id = ? FOR UPDATE',
                [$pitchId]
            );
            $booking = $this->connection->executeQuery(
                "SELECT b.*, p.opening_time, p.closing_time, p.price_per_hour
                 FROM {$this->table} b
                 INNER JOIN pitches p ON p.id = b.pitch_id
                 WHERE b.id = ? FOR UPDATE",
                [$bookingId]
            )->fetchAssociative();
            if (!$booking) {
                $this->connection->rollBack();
                return ['success' => false, 'error' => 'Đơn đặt sân không tồn tại.'];
            }
            if ((int)$booking['pitch_id'] !== $pitchId) {
                $this->connection->rollBack();
                return ['success' => false, 'error' => 'Lịch đặt vừa được chuyển sân. Vui lòng tải lại và thử lại.'];
            }
            $quote = $this->extensionQuote($booking, $minutes);
            if (!$quote['success']) {
                $this->connection->rollBack();
                return $quote;
            }

            $newTotal = (float)$booking['total_price'] + (float)$quote['amount'];
            $paymentStatus = self::calcPaymentStatus(
                $newTotal,
                (float)$booking['deposit'],
                (float)$booking['paid_amount']
            );
            $this->connection->executeStatement(
                "UPDATE {$this->table}
                 SET end_time = ?, total_price = ?, payment_status = ?, updated_at = NOW()
                 WHERE id = ? AND status = ?",
                [
                    $quote['end_time'],
                    $newTotal,
                    $paymentStatus,
                    $bookingId,
                    self::STATUS_IN_PROGRESS,
                ]
            );
            $this->connection->insert('booking_extensions', [
                'booking_id' => $bookingId,
                'start_time' => $quote['start_time'],
                'end_time' => $quote['end_time'],
                'amount' => $quote['amount'],
                'recorded_by' => $adminId,
                'created_at' => date('Y-m-d H:i:s'),
            ]);
            $this->connection->commit();
            return $quote;
        } catch (\Throwable $e) {
            if ($this->connection->isTransactionActive()) {
                $this->connection->rollBack();
            }
            error_log('Extending active booking #' . $bookingId . ' failed: ' . $e->getMessage());
            return ['success' => false, 'error' => 'Không thể gia hạn sân. Vui lòng thử lại.'];
        }
    }

    public function getExtensionsForBooking(int $bookingId): array
    {
        return $this->connection->executeQuery(
            "SELECT be.*, u.full_name AS recorded_by_name
             FROM booking_extensions be
             LEFT JOIN users u ON u.id = be.recorded_by
             WHERE be.booking_id = ?
             ORDER BY be.id ASC",
            [$bookingId]
        )->fetchAllAssociative();
    }

    public function getAllByDateRange($fromDate, $toDate, $pitchId = null)
    {
        $sql    = $this->buildBaseQuery() . " AND b.booking_date BETWEEN ? AND ?";
        $params = [$fromDate, $toDate];
        if ($pitchId) {
            $sql .= " AND b.pitch_id = ?";
            $params[] = $pitchId;
        }
        $sql .= " ORDER BY b.booking_date ASC, b.start_time ASC";
        return $this->connection->executeQuery($sql, $params)->fetchAllAssociative();
    }

    public function getForUser(int $userId): array
    {
        return $this->connection->executeQuery(
            "SELECT b.*, c.name AS customer_name, c.phone AS customer_phone,
                    c.email AS customer_email, p.name AS pitch_name, p.type AS pitch_type,
                    p.price_per_hour, u.full_name AS creator_name,
                    pr.id AS rating_id, pr.rating AS customer_rating, pr.comment AS rating_comment
             FROM {$this->table} b
             LEFT JOIN customers c ON c.id = b.customer_id
             LEFT JOIN pitches p ON p.id = b.pitch_id
             LEFT JOIN users u ON u.id = b.created_by
             LEFT JOIN pitch_ratings pr ON pr.booking_id = b.id AND pr.customer_user_id = b.created_by
             WHERE b.created_by = ?
             ORDER BY
                 CASE WHEN b.status = ? THEN 0 ELSE 1 END,
                 COALESCE(b.updated_at, b.created_at) DESC,
                 b.id DESC",
            [$userId, self::STATUS_CONFIRMED]
        )->fetchAllAssociative();
    }

    public function getOrCreateCheckInToken(int $bookingId, int $userId): ?string
    {
        $booking = $this->connection->executeQuery(
            "SELECT checkin_token, booking_date, status, payment_status
             FROM {$this->table}
             WHERE id = ? AND created_by = ?
             LIMIT 1",
            [$bookingId, $userId]
        )->fetchAssociative();

        if (!$booking
            || $booking['status'] !== self::STATUS_CONFIRMED
            || !in_array($booking['payment_status'], [self::PAY_DEPOSIT, self::PAY_PARTIAL, self::PAY_PAID], true)
            || $booking['booking_date'] < date('Y-m-d')) {
            return null;
        }

        if (empty($booking['checkin_token'])) {
            $token = bin2hex(random_bytes(32));
            $this->connection->executeStatement(
                "UPDATE {$this->table}
                 SET checkin_token = ?
                 WHERE id = ? AND created_by = ? AND status = ?
                   AND payment_status IN (?, ?, ?) AND checkin_token IS NULL",
                [
                    $token,
                    $bookingId,
                    $userId,
                    self::STATUS_CONFIRMED,
                    self::PAY_DEPOSIT,
                    self::PAY_PARTIAL,
                    self::PAY_PAID,
                ]
            );
            $booking = $this->connection->executeQuery(
                "SELECT checkin_token
                 FROM {$this->table}
                 WHERE id = ? AND created_by = ? AND status = ?
                   AND payment_status IN (?, ?, ?)
                 LIMIT 1",
                [
                    $bookingId,
                    $userId,
                    self::STATUS_CONFIRMED,
                    self::PAY_DEPOSIT,
                    self::PAY_PARTIAL,
                    self::PAY_PAID,
                ]
            )->fetchAssociative();
        }

        return !empty($booking['checkin_token']) ? (string)$booking['checkin_token'] : null;
    }

    public function getOrCreateSeriesCheckInToken(int $seriesId, int $userId): ?string
    {
        $series = $this->connection->executeQuery(
            "SELECT s.checkin_token
             FROM booking_series s
             INNER JOIN {$this->table} b ON b.series_id = s.id
             WHERE s.id = ? AND b.created_by = ? AND b.status = ?
               AND b.booking_date >= ? AND s.payment_status IN (?, ?, ?)
             LIMIT 1",
            [
                $seriesId,
                $userId,
                self::STATUS_CONFIRMED,
                date('Y-m-d'),
                self::PAY_DEPOSIT,
                self::PAY_PARTIAL,
                self::PAY_PAID,
            ]
        )->fetchAssociative();

        if (!$series) {
            return null;
        }

        if (empty($series['checkin_token'])) {
            $token = bin2hex(random_bytes(32));
            $this->connection->executeStatement(
                'UPDATE booking_series SET checkin_token = ? WHERE id = ? AND checkin_token IS NULL',
                [$token, $seriesId]
            );
            $series = $this->connection->executeQuery(
                'SELECT checkin_token FROM booking_series WHERE id = ? LIMIT 1',
                [$seriesId]
            )->fetchAssociative();
        }

        return !empty($series['checkin_token']) ? (string)$series['checkin_token'] : null;
    }

    public function findByCheckInToken(string $token): ?array
    {
        $token = trim($token);
        if (preg_match('/^BALL247-CHECKIN:([a-f0-9]{64})$/i', $token, $matches)) {
            $token = $matches[1];
        }
        $token = strtolower($token);
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            return null;
        }

        $today = date('Y-m-d');
        $booking = $this->connection->executeQuery(
            $this->buildBaseQuery() . " AND b.checkin_token = ?
             AND b.payment_status IN (?, ?, ?) LIMIT 1",
            [$token, self::PAY_DEPOSIT, self::PAY_PARTIAL, self::PAY_PAID]
        )->fetchAssociative();

        if ($booking) {
            return $booking;
        }

        $booking = $this->connection->executeQuery(
            $this->buildBaseQuery() . "
             AND b.booking_date = ? AND b.status IN (?, ?)
             AND b.series_id IN (
                 SELECT s.id FROM booking_series s
                 WHERE s.checkin_token = ? AND s.payment_status IN (?, ?, ?)
             )
             ORDER BY b.start_time ASC, b.id ASC LIMIT 1",
            [
                $today,
                self::STATUS_CONFIRMED,
                self::STATUS_IN_PROGRESS,
                $token,
                self::PAY_DEPOSIT,
                self::PAY_PARTIAL,
                self::PAY_PAID,
            ]
        )->fetchAssociative();

        if ($booking) {
            return $booking;
        }

        return null;
    }

    public function findCheckInDetails(int $id): ?array
    {
        return $this->connection->executeQuery(
            "SELECT b.*, c.name AS customer_name, c.phone AS customer_phone,
                    c.email AS customer_email, p.name AS pitch_name, p.type AS pitch_type,
                    staff.full_name AS checkin_staff_name
             FROM {$this->table} b
             LEFT JOIN customers c ON c.id = b.customer_id
             LEFT JOIN pitches p ON p.id = b.pitch_id
             LEFT JOIN users staff ON staff.id = b.checked_in_by
             WHERE b.id = ?
             LIMIT 1",
            [$id]
        )->fetchAssociative() ?: null;
    }

    public function findPendingVnpayBooking(
        int $userId,
        int $pitchId,
        int $courtNumber,
        string $bookingDate,
        string $startTime,
        string $endTime
    ): ?array {
        return $this->connection->executeQuery(
            "SELECT * FROM {$this->table}
             WHERE created_by = ?
               AND pitch_id = ?
               AND court_number = ?
               AND booking_date = ?
               AND start_time = ?
               AND end_time = ?
               AND payment_method = 'vnpay'
               AND payment_status = ?
               AND status = ?
             ORDER BY id DESC
             LIMIT 1",
            [
                $userId,
                $pitchId,
                $courtNumber,
                $bookingDate,
                $startTime,
                $endTime,
                self::PAY_UNPAID,
                self::STATUS_PENDING,
            ]
        )->fetchAssociative() ?: null;
    }

    public function saveVnpayReference(int $bookingId, ?int $seriesId, string $transactionRef, string $createDate): int
    {
        $sql = "UPDATE {$this->table}
                SET vnpay_txn_ref = ?, vnpay_transaction_date = ?, updated_at = NOW()
                WHERE " . ($seriesId ? 'series_id = ?' : 'id = ?');
        return $this->connection->executeStatement(
            $sql,
            $seriesId
                ? [$transactionRef, $createDate, $seriesId]
                : [$transactionRef, $createDate, $bookingId]
        );
    }

    /**
     * KIỂM TRA TRÙNG LỊCH - NGHIỆP VỤ CHÍNH
     * Các trường hợp trùng (overlap):
     *   - new_start < existing_end AND new_end > existing_start
     * Loại trừ lịch đang sửa ($excludeId)
     * Không tính lịch ĐÃ HỦY vì đã giải phóng giờ
     *
     * @return array|null Trả về booking bị trùng, null nếu không trùng
     */
    public function checkOverlap($pitchId, $date, $startTime, $endTime, $excludeId = null, $courtNumber = 1)
    {
        $isMerged = $this->connection->executeQuery(
            'SELECT is_merged FROM pitches WHERE id = ?',
            [(int)$pitchId]
        )->fetchOne();
        if ((int)$isMerged === 1) {
            $mergeWindow = $this->connection->executeQuery(
                "SELECT 1 FROM pitch_merges
                 WHERE merged_pitch_id = ? AND merge_date = ? AND status = 'active'
                   AND start_time <= ? AND end_time >= ?
                 LIMIT 1",
                [(int)$pitchId, $date, $startTime, $endTime]
            )->fetchOne();
            if ($mergeWindow === false) {
                return [
                    'merge_unavailable' => true,
                    'start_time' => $startTime,
                    'end_time' => $endTime,
                ];
            }
        }

        $sql = "SELECT b.*, c.name AS customer_name, c.phone AS customer_phone
                FROM {$this->table} b
                LEFT JOIN customers c ON c.id = b.customer_id
                WHERE b.pitch_id = ?
                                    AND b.court_number = ?
                  AND b.booking_date = ?
                  AND b.status <> ?
                  AND b.start_time < ?
                  AND b.end_time   > ?";
        $params = [$pitchId, (int)$courtNumber, $date, self::STATUS_CANCELLED, $endTime, $startTime];

        if ($excludeId !== null && $excludeId > 0) {
            $sql .= " AND b.id <> ?";
            $params[] = $excludeId;
        }

        $sql .= " LIMIT 1";
        $row = $this->connection->executeQuery($sql, $params)->fetchAssociative();
        return $row ?: null;
    }

    /**
     * Kiểm tra giờ đặt trong khoảng hoạt động.
     * 00:00 ở giờ kết thúc được hiểu là 24:00 (cuối ngày).
     */
    public function isWithinOperatingHours($startTime, $endTime, $openingTime = null, $closingTime = null)
    {
        $start = substr($startTime, 0, 5);
        $end = substr($endTime, 0, 5);
        if ($end === '00:00') $end = '24:00';

        if ($openingTime !== null) {
            $opening = substr($openingTime, 0, 5);
            if ($opening === '24:00') $opening = '00:00';
            if ($start < $opening) return false;
        }
        if ($closingTime !== null) {
            $closing = substr($closingTime, 0, 5);
            if ($closing === '00:00') $closing = '24:00';
            if ($end > $closing) return false;
        }

        if ($end !== '24:00' && $end <= $start) return false;
        return $start >= '00:00' && $end <= '24:00';
    }

    private function attachServicesToBookings(array $bookingIds, array $serviceItems)
    {
        if (!$serviceItems) {
            return;
        }

        usort($serviceItems, static fn ($a, $b) => (int)$a['service_id'] <=> (int)$b['service_id']);
        foreach ($serviceItems as $item) {
            $serviceId = (int)$item['service_id'];
            $quantity = (int)$item['quantity'];
            $service = $this->connection->executeQuery(
                "SELECT id, name, price, stock FROM services
                 WHERE id = ? AND status = 'active' FOR UPDATE",
                [$serviceId]
            )->fetchAssociative();

            if (!$service) {
                throw new \RuntimeException('Một dịch vụ đã ngừng kinh doanh. Vui lòng tải lại trang và chọn lại.');
            }
            if ((float)$service['price'] !== (float)$item['unit_price']) {
                throw new \RuntimeException('Giá dịch vụ "' . $service['name'] . '" vừa thay đổi. Vui lòng tải lại trang.');
            }

            $requiredStock = $quantity * count($bookingIds);
            if ((int)$service['stock'] < $requiredStock) {
                throw new \RuntimeException(
                    'Dịch vụ "' . $service['name'] . '" không đủ tồn kho cho '
                    . count($bookingIds) . ' buổi đã chọn.'
                );
            }

            $updated = $this->connection->executeStatement(
                "UPDATE services SET stock = stock - ?, updated_at = NOW()
                 WHERE id = ? AND status = 'active' AND stock >= ?",
                [$requiredStock, $serviceId, $requiredStock]
            );
            if ($updated !== 1) {
                throw new \RuntimeException('Không thể giữ tồn kho dịch vụ "' . $service['name'] . '". Vui lòng thử lại.');
            }

            foreach ($bookingIds as $bookingId) {
                $this->connection->executeStatement(
                    "INSERT INTO booking_services
                        (booking_id, service_id, quantity, unit_price, subtotal, created_at)
                     VALUES (?, ?, ?, ?, ?, NOW())",
                    [
                        (int)$bookingId,
                        $serviceId,
                        $quantity,
                        (float)$service['price'],
                        $quantity * (float)$service['price'],
                    ]
                );
            }
        }
    }

    /**
     * Kiểm tra trùng với khóa khung giờ
     */
    protected function checkPitchLockOverlap($pitchId, $date, $startTime, $endTime, $courtNumber = 1)
    {
        $lockObj = new \App\Models\PitchLock();
        return $lockObj->checkOverlap($pitchId, $date, $startTime, $endTime, null, $courtNumber);
    }

    /**
     * Tạo mới đặt sân - SỬ DỤNG TRANSACTION + LOCK ghi để tránh đặt đồng thời
     */
    public function create(array $data)
    {
        $this->connection->beginTransaction();

        try {
            $pitchId    = (int)$data['pitch_id'];
            $courtNumber = max(1, (int)($data['court_number'] ?? 1));
            $customerId = (int)$data['customer_id'];
            $date       = $data['booking_date'];
            $startTime  = $data['start_time'];
            $endTime    = $data['end_time'];
            $total      = (float)($data['total_price'] ?? 0);
            $deposit    = (float)($data['deposit'] ?? 0);
            $paid       = (float)($data['paid_amount'] ?? 0);

            $pitchLockSql = "SELECT id FROM pitches WHERE id = ? FOR UPDATE";
            $this->connection->executeQuery($pitchLockSql, [$pitchId]);

            $overlap = $this->checkOverlap($pitchId, $date, $startTime, $endTime, null, $courtNumber);
            if ($overlap) {
                $this->connection->rollBack();
                return [
                    'success' => false,
                    'error'   => !empty($overlap['merge_unavailable'])
                        ? 'Sân ghép chỉ đặt được trong ngày và khung giờ đã đăng ký.'
                        : 'Trùng lịch với đơn #' . $overlap['id'] . ' (Khách ' . ($overlap['customer_name'] ?? '') . ' ' . substr($overlap['start_time'],0,5) . '-' . substr($overlap['end_time'],0,5) . ')',
                    'overlap' => $overlap,
                ];
            }

            $lockOverlap = $this->checkPitchLockOverlap($pitchId, $date, $startTime, $endTime, $courtNumber);
            if ($lockOverlap) {
                $this->connection->rollBack();
                return [
                    'success' => false,
                    'error'   => 'Khung giờ này đã bị KHÓA (Lý do: ' . ($lockOverlap['reason'] ?? 'Bảo trì/Sự kiện') . ' ' . substr($lockOverlap['start_time'],0,5) . '-' . substr($lockOverlap['end_time'],0,5) . ')',
                ];
            }

            $payStatus = self::calcPaymentStatus($total, $deposit, $paid);

            $sql = "INSERT INTO {$this->table}
                (customer_id, pitch_id, court_number, booking_date, start_time, end_time,
                 total_price, deposit, paid_amount, payment_method, payment_status,
                 status, cancellation_reason, note, created_by, created_at, updated_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())";

            $this->connection->executeStatement($sql, [
                $customerId,
                $pitchId,
                $courtNumber,
                $date,
                $startTime,
                $endTime,
                $total,
                $deposit,
                $paid,
                $data['payment_method'] ?? 'cash',
                $data['payment_status'] ?? $payStatus,
                $data['status'] ?? self::STATUS_PENDING,
                null,
                isset($data['note']) ? trim($data['note']) : null,
                isset($data['created_by']) ? ((int)$data['created_by'] ?: null) : null,
            ]);

            $id = (int)$this->connection->lastInsertId();
            $this->attachServicesToBookings([$id], $data['services'] ?? []);

            $this->connection->commit();

            return ['success' => true, 'id' => $id];
        } catch (\Throwable $e) {
            if ($this->connection->isTransactionActive()) {
                $this->connection->rollBack();
            }
            return [
                'success' => false,
                'error' => $e instanceof \RuntimeException
                    ? $e->getMessage()
                    : 'Lỗi hệ thống khi tạo lịch đặt. Vui lòng thử lại.',
            ];
        }
    }

    public function createMonthlySeries(array $seriesData, array $occurrences)
    {
        if (!$occurrences) {
            return ['success' => false, 'error' => 'Tháng đã chọn không còn buổi đặt phù hợp.'];
        }

        $this->connection->beginTransaction();
        try {
            $pitchId = (int)$seriesData['pitch_id'];
            $courtNumber = max(1, (int)($seriesData['court_number'] ?? 1));
            $this->connection->executeQuery(
                'SELECT id FROM pitches WHERE id = ? FOR UPDATE',
                [$pitchId]
            );

            foreach ($occurrences as $occurrence) {
                $occurrenceStart = $occurrence['start_time'] ?? $seriesData['start_time'];
                $occurrenceEnd = $occurrence['end_time'] ?? $seriesData['end_time'];
                $overlap = $this->checkOverlap(
                    $pitchId,
                    $occurrence['booking_date'],
                    $occurrenceStart,
                    $occurrenceEnd,
                    null,
                    $courtNumber
                );
                if ($overlap) {
                    $this->connection->rollBack();
                    return [
                        'success' => false,
                        'error' => 'Lịch cố định bị trùng ngày '
                            . date('d/m/Y', strtotime($occurrence['booking_date']))
                            . ' ở khung giờ ' . substr($occurrenceStart, 0, 5) . '-'
                            . substr($occurrenceEnd, 0, 5) . '. Bạn có thể chọn khung giờ khác '
                            . 'hoặc chuyển sang đặt một lần theo ngày.',
                    ];
                }

                $lockOverlap = $this->checkPitchLockOverlap(
                    $pitchId,
                    $occurrence['booking_date'],
                    $occurrenceStart,
                    $occurrenceEnd,
                    $courtNumber
                );
                if ($lockOverlap) {
                    $this->connection->rollBack();
                    return [
                        'success' => false,
                        'error' => 'Lịch cố định trùng khung giờ bị khóa ngày '
                            . date('d/m/Y', strtotime($occurrence['booking_date']))
                            . '. Bạn có thể chọn khung giờ khác '
                            . 'hoặc chuyển sang đặt một lần theo ngày.',
                    ];
                }
            }

            $this->connection->executeStatement(
                "INSERT INTO booking_series
                    (customer_id, pitch_id, court_number, booking_month, recurrence_type, recurrence_weekdays,
                     start_time, end_time,
                     total_price, deposit, paid_amount, payment_method, payment_status, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, 'vnpay', ?, NOW())",
                [
                    (int)$seriesData['customer_id'],
                    $pitchId,
                    $courtNumber,
                    $seriesData['booking_month'],
                    $seriesData['recurrence_type'] ?? 'daily_30',
                    $seriesData['recurrence_weekdays'] ?? null,
                    $seriesData['start_time'],
                    $seriesData['end_time'],
                    (float)$seriesData['total_price'],
                    (float)$seriesData['deposit'],
                    self::PAY_UNPAID,
                ]
            );
            $seriesId = (int)$this->connection->lastInsertId();

            $bookingIds = [];
            foreach ($occurrences as $occurrence) {
                $this->connection->executeStatement(
                    "INSERT INTO {$this->table}
                        (customer_id, pitch_id, court_number, booking_date, start_time, end_time,
                         total_price, deposit, paid_amount, payment_method, payment_status,
                         status, cancellation_reason, note, created_by, series_id, created_at, updated_at)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0, 'vnpay', ?, ?, NULL, ?, ?, ?, NOW(), NOW())",
                    [
                        (int)$seriesData['customer_id'],
                        $pitchId,
                        $courtNumber,
                        $occurrence['booking_date'],
                        $occurrence['start_time'] ?? $seriesData['start_time'],
                        $occurrence['end_time'] ?? $seriesData['end_time'],
                        (float)$occurrence['total_price'],
                        (float)$occurrence['deposit'],
                        self::PAY_UNPAID,
                        self::STATUS_PENDING,
                        $seriesData['note'] ?? '',
                        isset($seriesData['created_by']) ? ((int)$seriesData['created_by'] ?: null) : null,
                        $seriesId,
                    ]
                );
                $bookingIds[] = (int)$this->connection->lastInsertId();
            }

            $this->attachServicesToBookings($bookingIds, $seriesData['services'] ?? []);

            $this->connection->commit();
            return [
                'success' => true,
                'series_id' => $seriesId,
                'booking_ids' => $bookingIds,
                'first_booking_id' => $bookingIds[0],
            ];
        } catch (\Throwable $e) {
            if ($this->connection->isTransactionActive()) {
                $this->connection->rollBack();
            }
            error_log('Monthly booking creation failed: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => $e instanceof \RuntimeException
                    ? $e->getMessage()
                    : 'Không thể tạo lịch đặt tháng. Vui lòng thử lại.',
            ];
        }
    }

    public function findSeries($id)
    {
        return $this->connection->executeQuery(
            'SELECT * FROM booking_series WHERE id = ? LIMIT 1',
            [(int)$id]
        )->fetchAssociative() ?: null;
    }

    public function getSeriesFirstBookingId($seriesId)
    {
        $id = $this->connection->executeQuery(
            "SELECT id FROM {$this->table}
             WHERE series_id = ?
             ORDER BY booking_date ASC, id ASC LIMIT 1",
            [(int)$seriesId]
        )->fetchOne();

        return $id ? (int)$id : null;
    }

    public function getSeriesBookingIds(int $seriesId): array
    {
        return array_map(
            'intval',
            $this->connection->executeQuery(
                "SELECT id FROM {$this->table} WHERE series_id = ? ORDER BY booking_date ASC, id ASC",
                [$seriesId]
            )->fetchFirstColumn()
        );
    }

    /**
     * Khoảng ngày thực tế của một gói đặt cố định (dựa trên các booking con).
     */
    public function getSeriesDateRange(int $seriesId): array
    {
        $row = $this->connection->executeQuery(
            "SELECT MIN(booking_date) AS start_date, MAX(booking_date) AS end_date, COUNT(*) AS total
             FROM {$this->table} WHERE series_id = ?",
            [$seriesId]
        )->fetchAssociative();

        return [
            'start_date' => $row['start_date'] ?? null,
            'end_date'   => $row['end_date'] ?? null,
            'total'      => (int)($row['total'] ?? 0),
        ];
    }

    /**
     * Đánh dấu đã gửi email xác nhận đặt cọc thành công cho đơn.
     * Đặt email_sent_at để chống gửi trùng và xoá lỗi gửi trước đó (nếu có).
     */
    public function markDepositEmailSent(int $bookingId): void
    {
        $this->connection->executeStatement(
            "UPDATE {$this->table}
             SET email_sent_at = NOW(), email_send_error = NULL
             WHERE id = ? AND email_sent_at IS NULL",
            [$bookingId]
        );
    }

    /**
     * Ghi nhận thất bại khi gửi email: tăng số lần thử và lưu thông báo lỗi.
     * Không đụng tới trạng thái thanh toán để không làm sai dữ liệu giao dịch.
     */
    public function markDepositEmailFailed(int $bookingId, string $error): void
    {
        $this->connection->executeStatement(
            "UPDATE {$this->table}
             SET email_send_attempts = email_send_attempts + 1, email_send_error = ?
             WHERE id = ? AND email_sent_at IS NULL",
            [mb_substr($error, 0, 500), $bookingId]
        );
    }

    /**
     * Danh sách id đơn cần gửi lại email xác nhận cọc:
     * đã có tiền cọc/thanh toán, chưa gửi thành công và chưa vượt quá số lần thử.
     *
     * @return int[]
     */
    public function findPendingDepositEmailIds(int $limit = 30, int $maxAttempts = 5): array
    {
        $limit = max(1, $limit);
        $maxAttempts = max(1, $maxAttempts);

        return array_map(
            'intval',
            $this->connection->executeQuery(
                "SELECT id FROM {$this->table}
                 WHERE email_sent_at IS NULL
                   AND payment_status IN (?, ?, ?)
                   AND email_send_attempts < ?
                 ORDER BY id DESC
                 LIMIT {$limit}",
                [self::PAY_DEPOSIT, self::PAY_PARTIAL, self::PAY_PAID, $maxAttempts]
            )->fetchFirstColumn()
        );
    }

    /**
     * Thống kê tổng hợp theo các series_id (dùng để gộp gói đặt tháng thành 1 dòng ở admin).
     * Trả về map: series_id => [count, min_date, max_date, total_price, paid_amount, deposit].
     */
    public function getSeriesSummary(array $seriesIds): array
    {
        $seriesIds = array_values(array_unique(array_map('intval', $seriesIds)));
        if (!$seriesIds) {
            return [];
        }
        $placeholders = implode(',', array_fill(0, count($seriesIds), '?'));
        $rows = $this->connection->executeQuery(
            "SELECT b.series_id,
                    COUNT(*) AS count,
                    MIN(b.booking_date) AS min_date,
                    MAX(b.booking_date) AS max_date,
                    SUM(b.total_price) AS total_price,
                    SUM(b.paid_amount) AS paid_amount,
                    SUM(b.deposit) AS deposit,
                    MAX(s.recurrence_type) AS recurrence_type,
                    MAX(s.recurrence_weekdays) AS recurrence_weekdays
             FROM {$this->table} b
             LEFT JOIN booking_series s ON s.id = b.series_id
             WHERE b.series_id IN ({$placeholders})
             GROUP BY b.series_id",
            $seriesIds
        )->fetchAllAssociative();

        $weekdaySeriesIds = [];
        foreach ($rows as $row) {
            if (($row['recurrence_type'] ?? '') === 'weekdays') {
                $weekdaySeriesIds[] = (int)$row['series_id'];
            }
        }
        $weekdayTimeSlots = [];
        if ($weekdaySeriesIds) {
            $weekdayPlaceholders = implode(',', array_fill(0, count($weekdaySeriesIds), '?'));
            $timeRows = $this->connection->executeQuery(
                "SELECT DISTINCT series_id, booking_date, start_time, end_time
                 FROM {$this->table}
                 WHERE series_id IN ({$weekdayPlaceholders})
                 ORDER BY booking_date ASC, start_time ASC",
                $weekdaySeriesIds
            )->fetchAllAssociative();
            foreach ($timeRows as $timeRow) {
                $seriesId = (int)$timeRow['series_id'];
                $weekday = (int)date('N', strtotime($timeRow['booking_date']));
                $range = substr($timeRow['start_time'], 0, 5) . '–' . substr($timeRow['end_time'], 0, 5);
                $weekdayTimeSlots[$seriesId][$weekday][] = $range;
            }
        }

        $map = [];
        foreach ($rows as $row) {
            $seriesId = (int)$row['series_id'];
            $map[(int)$row['series_id']] = [
                'count'       => (int)$row['count'],
                'min_date'    => $row['min_date'],
                'max_date'    => $row['max_date'],
                'total_price' => (float)$row['total_price'],
                'paid_amount' => (float)$row['paid_amount'],
                'deposit'     => (float)$row['deposit'],
                'recurrence_type' => $row['recurrence_type'] ?? 'daily_30',
                'recurrence_weekdays' => $row['recurrence_weekdays'] ?? null,
                'weekday_time_slots' => self::formatWeekdayTimeSlots(
                    $weekdayTimeSlots[$seriesId] ?? []
                ),
            ];
        }
        return $map;
    }

    public function monthlySeriesForAdmin(array $filters = []): array
    {
        $where = [];
        $params = [];

        if (!empty($filters['month']) && preg_match('/^\d{4}-\d{2}$/', (string)$filters['month'])) {
            [$year, $month] = array_map('intval', explode('-', $filters['month']));
            if (checkdate($month, 1, $year)) {
                $where[] = 's.booking_month = ?';
                $params[] = sprintf('%04d-%02d-01', $year, $month);
            }
        }
        if (!empty($filters['q'])) {
            $query = '%' . trim((string)$filters['q']) . '%';
            $where[] = '(CAST(s.id AS CHAR) LIKE ? OR c.name LIKE ? OR c.phone LIKE ? OR p.name LIKE ?)';
            array_push($params, $query, $query, $query, $query);
        }

        $sql = "SELECT s.id AS series_id, s.booking_month, s.recurrence_type, s.court_number,
                       s.recurrence_weekdays, s.start_time, s.end_time, s.created_at,
                       c.name AS customer_name, c.phone AS customer_phone,
                       p.name AS pitch_name, p.type AS pitch_type,
                       b.first_booking_id, b.occurrence_count, b.start_date, b.end_date,
                       b.total_price, b.deposit, b.paid_amount
                FROM booking_series s
                JOIN (
                    SELECT series_id, MIN(id) AS first_booking_id, COUNT(*) AS occurrence_count,
                           MIN(booking_date) AS start_date, MAX(booking_date) AS end_date,
                           SUM(total_price) AS total_price, SUM(deposit) AS deposit,
                           SUM(paid_amount) AS paid_amount
                    FROM {$this->table}
                    WHERE series_id IS NOT NULL
                    GROUP BY series_id
                ) b ON b.series_id = s.id
                LEFT JOIN (
                    SELECT id, MAX(name) AS name, MAX(phone) AS phone
                    FROM customers
                    GROUP BY id
                ) c ON c.id = s.customer_id
                LEFT JOIN pitches p ON p.id = s.pitch_id";
        if ($where) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY s.booking_month DESC, s.created_at DESC, s.id DESC';

        return $this->connection->executeQuery($sql, $params)->fetchAllAssociative();
    }

    public function monthlySeriesCheckInHistory(int $seriesId): ?array
    {
        $series = $this->connection->executeQuery(
            "SELECT s.id AS series_id, s.booking_month, s.court_number,
                    c.name AS customer_name, c.phone AS customer_phone,
                    p.name AS pitch_name
             FROM booking_series s
             LEFT JOIN customers c ON c.id = s.customer_id
             LEFT JOIN pitches p ON p.id = s.pitch_id
             WHERE s.id = ?
             LIMIT 1",
            [$seriesId]
        )->fetchAssociative();

        if (!$series) {
            return null;
        }

        $series['sessions'] = $this->connection->executeQuery(
            "SELECT b.id, b.booking_date, b.start_time, b.end_time, b.status,
                    b.checked_in_at, staff.full_name AS checkin_staff_name
             FROM {$this->table} b
             LEFT JOIN users staff ON staff.id = b.checked_in_by
             WHERE b.series_id = ?
             ORDER BY b.booking_date ASC, b.start_time ASC, b.id ASC",
            [$seriesId]
        )->fetchAllAssociative();

        return $series;
    }

    /**
     * Ghi nhận thanh toán cho CẢ gói đặt tháng (series).
     * Phân bổ số tiền vào các booking con theo thứ tự ngày tăng dần.
     */
    public function addSeriesPayment(int $seriesId, float $amount, string $method = 'cash', ?int $recordedBy = null): array
    {
        if ($amount <= 0) {
            return ['success' => false, 'error' => 'Số tiền thanh toán phải lớn hơn 0'];
        }
        if (!array_key_exists($method, self::getPaymentMethods())) {
            return ['success' => false, 'error' => 'Phương thức thanh toán không hợp lệ'];
        }

        $this->connection->beginTransaction();
        try {
            $series = $this->connection->executeQuery(
                'SELECT total_price, deposit, paid_amount, payment_status FROM booking_series WHERE id = ? FOR UPDATE',
                [$seriesId]
            )->fetchAssociative();
            if (!$series) {
                $this->connection->rollBack();
                return ['success' => false, 'error' => 'Gói đặt sân không tồn tại'];
            }

            $seriesTotal = (float)$series['total_price'];
            $seriesPaid = (float)$series['paid_amount'];
            $seriesRemaining = max(0, $seriesTotal - $seriesPaid);
            if ($amount > $seriesRemaining + 0.0001) {
                $this->connection->rollBack();
                return ['success' => false, 'error' => 'Số tiền vượt quá số còn phải trả của gói'];
            }

            // Lấy tất cả booking con còn nợ, sắp xếp theo ngày tăng dần.
            $bookings = $this->connection->executeQuery(
                "SELECT id, total_price, paid_amount, deposit FROM {$this->table}
                 WHERE series_id = ? AND status <> ? AND paid_amount < total_price
                 ORDER BY booking_date ASC, id ASC FOR UPDATE",
                [$seriesId, self::STATUS_CANCELLED]
            )->fetchAllAssociative();

            $remainingToAllocate = $amount;
            $firstBookingId = null;
            foreach ($bookings as $b) {
                if ($remainingToAllocate <= 0.0001) break;
                $bRemaining = max(0, (float)$b['total_price'] - (float)$b['paid_amount']);
                $allocate = min($bRemaining, $remainingToAllocate);
                $newPaid = (float)$b['paid_amount'] + $allocate;
                $newStatus = self::calcPaymentStatus((float)$b['total_price'], (float)$b['deposit'], $newPaid);
                $this->connection->executeStatement(
                    "UPDATE {$this->table} SET paid_amount = ?, payment_status = ?, payment_method = ?, updated_at = NOW() WHERE id = ?",
                    [$newPaid, $newStatus, $method, (int)$b['id']]
                );
                if ($firstBookingId === null) $firstBookingId = (int)$b['id'];
                $remainingToAllocate -= $allocate;
            }

            // Cập nhật series summary (không đổi payment_method vì enum chỉ cho phép 'vnpay' - là phương thức cọc).
            $newSeriesPaid = $seriesPaid + $amount;
            $newSeriesStatus = self::calcPaymentStatus($seriesTotal, (float)$series['deposit'], $newSeriesPaid);
            $this->connection->executeStatement(
                "UPDATE booking_series SET paid_amount = ?, payment_status = ?, updated_at = NOW() WHERE id = ?",
                [$newSeriesPaid, $newSeriesStatus, $seriesId]
            );

            if ((float)$series['deposit'] > 0 && $newSeriesPaid >= (float)$series['deposit']) {
                $this->confirmPendingSeriesBookings($seriesId);
            }

            // Ghi giao dịch (gắn vào booking đầu tiên của series để hiển thị trong lịch sử).
            $refBookingId = $firstBookingId ?? (int)$this->connection->executeQuery(
                "SELECT id FROM {$this->table} WHERE series_id = ? ORDER BY booking_date ASC, id ASC LIMIT 1",
                [$seriesId]
            )->fetchOne();

            $this->connection->insert('booking_payment_transactions', [
                'booking_id' => $refBookingId,
                'amount' => $amount,
                'payment_method' => $method,
                'status' => 'success',
                'note' => 'Thu tiền nốt gói đặt tháng tại sân',
                'recorded_by' => $recordedBy,
                'created_at' => date('Y-m-d H:i:s'),
            ]);

            $this->connection->commit();
            return ['success' => true, 'payment_status' => $newSeriesStatus, 'series_paid' => $newSeriesPaid];
        } catch (\Throwable $e) {
            if ($this->connection->isTransactionActive()) {
                $this->connection->rollBack();
            }
            error_log('Series payment failed for series #' . $seriesId . ': ' . $e->getMessage());
            return ['success' => false, 'error' => 'Không thể ghi nhận thanh toán. Vui lòng thử lại.'];
        }
    }

    public function recordSeriesVnpayDeposit(int $seriesId, ?string $transactionNo = null): array
    {
        $this->connection->beginTransaction();
        try {
            $series = $this->connection->executeQuery(
                'SELECT * FROM booking_series WHERE id = ? FOR UPDATE',
                [$seriesId]
            )->fetchAssociative();
            if (!$series || $series['payment_method'] !== 'vnpay' || (float)$series['deposit'] <= 0) {
                $this->connection->rollBack();
                return ['success' => false, 'error' => 'Không tìm thấy thông tin đặt cọc VNPay hợp lệ.'];
            }

            $bookings = $this->connection->executeQuery(
                "SELECT id, total_price, deposit, status FROM {$this->table}
                 WHERE series_id = ? ORDER BY booking_date ASC FOR UPDATE",
                [$seriesId]
            )->fetchAllAssociative();
            if (!$bookings || array_filter($bookings, static function ($booking) {
                return $booking['status'] === self::STATUS_CANCELLED;
            })) {
                $this->connection->rollBack();
                return ['success' => false, 'error' => 'Lịch đặt tháng không còn đầy đủ để ghi nhận thanh toán.'];
            }

            $firstConfirmation = (float)$series['paid_amount'] < (float)$series['deposit'];
            if ($firstConfirmation) {
                foreach ($bookings as $booking) {
                    $paymentStatus = self::calcPaymentStatus(
                        (float)$booking['total_price'],
                        (float)$booking['deposit'],
                        (float)$booking['deposit']
                    );
                    $this->connection->executeStatement(
                        "UPDATE {$this->table}
                         SET paid_amount = deposit, payment_status = ?,
                             vnpay_transaction_no = COALESCE(?, vnpay_transaction_no), updated_at = NOW()
                         WHERE id = ?",
                            [$paymentStatus, $transactionNo, (int)$booking['id']]
                        );
                    $this->recordVnpayDepositTransaction(
                        (int)$booking['id'],
                        (float)$booking['deposit'],
                        'M' . $seriesId . '_' . (string)($transactionNo ?? 'unknown')
                    );
                }
                $this->connection->executeStatement(
                    "UPDATE booking_series
                     SET paid_amount = deposit, payment_status = ?, updated_at = NOW()
                     WHERE id = ?",
                    [self::calcPaymentStatus(
                        (float)$series['total_price'],
                        (float)$series['deposit'],
                        (float)$series['deposit']
                    ), $seriesId]
                );
            }
            if ($firstConfirmation || (float)$series['paid_amount'] >= (float)$series['deposit']) {
                $this->confirmPendingSeriesBookings($seriesId);
            }
            if ($transactionNo !== null) {
                $this->connection->executeStatement(
                    "UPDATE {$this->table} SET vnpay_transaction_no = ?, updated_at = NOW()
                     WHERE series_id = ?",
                    [$transactionNo, $seriesId]
                );
            }

            $this->connection->commit();
            return ['success' => true, 'first_confirmation' => $firstConfirmation];
        } catch (\Throwable $e) {
            if ($this->connection->isTransactionActive()) {
                $this->connection->rollBack();
            }
            error_log('VNPay monthly deposit update failed for series #' . $seriesId . ': ' . $e->getMessage());
            return ['success' => false, 'error' => 'Không thể cập nhật trạng thái thanh toán VNPay.'];
        }
    }

    /**
     * Cập nhật đặt sân - Cũng dùng transaction và kiểm tra trùng lại nếu thay đổi sân/ngày/giờ
     */
    public function updateBooking($id, array $data)
    {
        $booking = $this->find($id);
        if (!$booking) return ['success' => false, 'error' => 'Lịch đặt không tồn tại'];

        $this->connection->beginTransaction();

        try {
            $pitchId    = (int)($data['pitch_id']   ?? $booking['pitch_id']);
            $courtNumber = (int)($data['court_number'] ?? $booking['court_number'] ?? 1);
            $date       = $data['booking_date']      ?? $booking['booking_date'];
            $startTime  = $data['start_time']        ?? $booking['start_time'];
            $endTime    = $data['end_time']          ?? $booking['end_time'];
            $total      = (float)($data['total_price']   ?? $booking['total_price']);
            $deposit    = (float)($data['deposit']       ?? $booking['deposit']);
            $paid       = (float)($data['paid_amount']   ?? $booking['paid_amount']);

            $timeOrPitchChanged = (
                $pitchId   !== (int)$booking['pitch_id'] ||
                $courtNumber !== (int)($booking['court_number'] ?? 1) ||
                $date      !== $booking['booking_date'] ||
                $startTime !== $booking['start_time'] ||
                $endTime   !== $booking['end_time']
            );

            if ($timeOrPitchChanged && $booking['status'] !== self::STATUS_CANCELLED) {
                $lockSql = "SELECT id FROM pitches WHERE id = ? FOR UPDATE";
                $this->connection->executeQuery($lockSql, [$pitchId]);

                $overlap = $this->checkOverlap($pitchId, $date, $startTime, $endTime, (int)$id, $courtNumber);
                if ($overlap) {
                    $this->connection->rollBack();
                    return [
                        'success' => false,
                        'error'   => !empty($overlap['merge_unavailable'])
                            ? 'Sân ghép chỉ đặt được trong ngày và khung giờ đã đăng ký.'
                            : 'Trùng lịch với đơn #' . $overlap['id'] . ' (Khách ' . ($overlap['customer_name'] ?? '') . ' ' . substr($overlap['start_time'],0,5) . '-' . substr($overlap['end_time'],0,5) . ')',
                    ];
                }

                $lockOverlap = $this->checkPitchLockOverlap($pitchId, $date, $startTime, $endTime, $courtNumber);
                if ($lockOverlap) {
                    $this->connection->rollBack();
                    return [
                        'success' => false,
                        'error'   => 'Khung giờ này đã bị KHÓA (Lý do: ' . ($lockOverlap['reason'] ?? 'Bảo trì/Sự kiện') . ')',
                    ];
                }
            }

            $payStatus = self::calcPaymentStatus($total, $deposit, $paid);

            $customerId = isset($data['customer_id']) ? (int)$data['customer_id'] : null;
            $sqlParts = [];
            $params   = [];

            if ($customerId !== null) { $sqlParts[] = "customer_id = ?";    $params[] = $customerId; }
            $sqlParts[] = "pitch_id = ?";        $params[] = $pitchId;
            $sqlParts[] = "court_number = ?";    $params[] = $courtNumber;
            $sqlParts[] = "booking_date = ?";    $params[] = $date;
            $sqlParts[] = "start_time = ?";      $params[] = $startTime;
            $sqlParts[] = "end_time = ?";        $params[] = $endTime;
            $sqlParts[] = "total_price = ?";     $params[] = $total;
            $sqlParts[] = "deposit = ?";         $params[] = $deposit;
            $sqlParts[] = "paid_amount = ?";     $params[] = $paid;
            if (isset($data['payment_method'])) { $sqlParts[] = "payment_method = ?"; $params[] = $data['payment_method']; }
            $sqlParts[] = "payment_status = ?";  $params[] = $payStatus;
            if (isset($data['status'])) {
                $sqlParts[] = "status = ?";
                $params[] = $data['status'];
                if ($data['status'] === self::STATUS_CONFIRMED && $date >= date('Y-m-d')) {
                    $checkInToken = !empty($booking['checkin_token'])
                        ? (string)$booking['checkin_token']
                        : bin2hex(random_bytes(32));
                    $sqlParts[] = "checkin_token = ?";
                    $params[] = $checkInToken;

                    if (!empty($booking['series_id'])) {
                        $seriesToken = bin2hex(random_bytes(32));
                        $this->connection->executeStatement(
                            "UPDATE booking_series
                             SET checkin_token = COALESCE(checkin_token, ?)
                             WHERE id = ?",
                            [$seriesToken, (int)$booking['series_id']]
                        );
                    }
                }
            }
            if (isset($data['note']))           { $sqlParts[] = "note = ?";            $params[] = trim($data['note']); }
            if (array_key_exists('cancellation_reason', $data)) {
                $sqlParts[] = "cancellation_reason = ?";
                $params[] = trim($data['cancellation_reason']) ?: null;
            }
            if ($timeOrPitchChanged) {
                $sqlParts[] = "checkin_token = NULL";
            }
            $sqlParts[] = "updated_at = NOW()";

            $params[] = (int)$id;
            $sql = "UPDATE {$this->table} SET " . implode(", ", $sqlParts) . " WHERE id = ?";

            $this->connection->executeStatement($sql, $params);

            $this->connection->commit();
            return ['success' => true, 'id' => (int)$id];
        } catch (\Throwable $e) {
            if ($this->connection->isTransactionActive()) {
                $this->connection->rollBack();
            }
            return ['success' => false, 'error' => 'Lỗi hệ thống: ' . $e->getMessage()];
        }
    }

    public function cancel($id, $reason, bool $refunded = false, bool $onlyIfUnpaidPending = false)
    {
        $this->connection->beginTransaction();
        try {
            $booking = $this->connection->executeQuery(
                "SELECT id, status, payment_status, series_id FROM {$this->table} WHERE id = ? FOR UPDATE",
                [(int)$id]
            )->fetchAssociative();
            if (!$booking) {
                $this->connection->rollBack();
                return ['success' => false, 'error' => 'Lịch đặt không tồn tại'];
            }
            if ($onlyIfUnpaidPending) {
                if ($booking['status'] === self::STATUS_CANCELLED
                    && $booking['payment_status'] === self::PAY_UNPAID) {
                    $this->connection->commit();
                    return ['success' => true];
                }
                if ($booking['status'] !== self::STATUS_PENDING
                    || $booking['payment_status'] !== self::PAY_UNPAID) {
                    $this->connection->rollBack();
                    return ['success' => false, 'error' => 'Đơn không còn ở trạng thái chờ cọc'];
                }
            }

            if ($booking['status'] !== self::STATUS_CANCELLED) {
                $services = $this->connection->executeQuery(
                    "SELECT service_id, SUM(quantity) AS quantity
                     FROM booking_services WHERE booking_id = ?
                     GROUP BY service_id ORDER BY service_id ASC",
                    [(int)$id]
                )->fetchAllAssociative();
                foreach ($services as $service) {
                    $this->connection->executeStatement(
                        "UPDATE services SET stock = stock + ?, updated_at = NOW() WHERE id = ?",
                        [(int)$service['quantity'], (int)$service['service_id']]
                    );
                }

                $this->connection->executeStatement(
                    "UPDATE {$this->table}
                     SET status = ?, cancellation_reason = ?,
                         paid_amount = IF(?, 0, paid_amount),
                         payment_status = IF(?, ?, payment_status),
                         updated_at = NOW()
                     WHERE id = ?",
                    [
                        self::STATUS_CANCELLED,
                        trim($reason) ?: null,
                        $refunded ? 1 : 0,
                        $refunded ? 1 : 0,
                        self::PAY_UNPAID,
                        (int)$id,
                    ]
                );
                if ($refunded && !empty($booking['series_id'])) {
                    $seriesId = (int)$booking['series_id'];
                    $series = $this->findSeries($seriesId);
                    if ($series) {
                        $seriesPaid = (float)$this->connection->executeQuery(
                            "SELECT COALESCE(SUM(paid_amount), 0)
                             FROM {$this->table} WHERE series_id = ?",
                            [$seriesId]
                        )->fetchOne();
                        $this->connection->executeStatement(
                            "UPDATE booking_series
                             SET paid_amount = ?, payment_status = ?, updated_at = NOW()
                             WHERE id = ?",
                            [
                                $seriesPaid,
                                self::calcPaymentStatus(
                                    (float)$series['total_price'],
                                    (float)$series['deposit'],
                                    $seriesPaid
                                ),
                                $seriesId,
                            ]
                        );
                    }
                }
            }

            $this->connection->commit();
            return ['success' => true];
        } catch (\Throwable $e) {
            if ($this->connection->isTransactionActive()) {
                $this->connection->rollBack();
            }
            error_log('Booking cancellation failed for #' . (int)$id . ': ' . $e->getMessage());
            return ['success' => false, 'error' => 'Không thể hủy đơn đặt sân.'];
        }
    }

    public function addPayment(int $id, float $amount, string $method = 'cash', ?int $recordedBy = null): array
    {
        $this->connection->beginTransaction();
        try {
            $booking = $this->connection->executeQuery(
                "SELECT id, total_price, deposit, paid_amount, payment_method, payment_status, status, series_id,
                        booking_date, checkin_token
                 FROM {$this->table} WHERE id = ? FOR UPDATE",
                [$id]
            )->fetchAssociative();
            if (!$booking) {
                $this->connection->rollBack();
                return ['success' => false, 'error' => 'Lịch đặt không tồn tại'];
            }
            if ($booking['status'] === self::STATUS_CANCELLED) {
                $this->connection->rollBack();
                return ['success' => false, 'error' => 'Lịch đã bị hủy, không thể thanh toán'];
            }
            if ($amount <= 0) {
                $this->connection->rollBack();
                return ['success' => false, 'error' => 'Số tiền thanh toán phải lớn hơn 0'];
            }

            $paid = (float)$booking['paid_amount'] + $amount;
            $total = (float)$booking['total_price'];
            if ($paid > $total + 0.0001) {
                $this->connection->rollBack();
                return ['success' => false, 'error' => 'Số tiền thanh toán vượt quá số còn phải trả'];
            }

            $paymentStatus = self::calcPaymentStatus($total, (float)$booking['deposit'], $paid);
            $this->connection->executeStatement(
                "UPDATE {$this->table}
                 SET paid_amount = ?, payment_method = ?, payment_status = ?, updated_at = NOW()
                 WHERE id = ?",
                [$paid, $method, $paymentStatus, $id]
            );
            if ($booking['status'] === self::STATUS_PENDING
                && (float)$booking['deposit'] > 0
                && $paid >= (float)$booking['deposit']) {
                $this->confirmPendingBooking(
                    $id,
                    (string)$booking['booking_date'],
                    $booking['checkin_token'] !== null ? (string)$booking['checkin_token'] : null
                );
            }
            $this->connection->insert('booking_payment_transactions', [
                'booking_id' => $id,
                'amount' => $amount,
                'payment_method' => $method,
                'status' => 'success',
                'note' => 'Thu tiền tại quầy',
                'recorded_by' => $recordedBy,
                'created_at' => date('Y-m-d H:i:s'),
            ]);

            if (!empty($booking['series_id'])) {
                $seriesId = (int)$booking['series_id'];
                $series = $this->connection->executeQuery(
                    'SELECT total_price, deposit FROM booking_series WHERE id = ? FOR UPDATE',
                    [$seriesId]
                )->fetchAssociative();
                if ($series) {
                    $seriesPaid = (float)$this->connection->executeQuery(
                        "SELECT COALESCE(SUM(paid_amount), 0) FROM {$this->table} WHERE series_id = ?",
                        [$seriesId]
                    )->fetchOne();
                    $this->connection->executeStatement(
                        "UPDATE booking_series SET paid_amount = ?, payment_status = ?, updated_at = NOW() WHERE id = ?",
                        [
                            $seriesPaid,
                            self::calcPaymentStatus(
                                (float)$series['total_price'],
                                (float)$series['deposit'],
                                $seriesPaid
                            ),
                            $seriesId,
                        ]
                    );
                }
            }

            $this->connection->commit();
            return ['success' => true, 'payment_status' => $paymentStatus];
        } catch (\Throwable $e) {
            if ($this->connection->isTransactionActive()) {
                $this->connection->rollBack();
            }
            error_log('Payment recording failed for booking #' . $id . ': ' . $e->getMessage());
            return ['success' => false, 'error' => 'Không thể ghi nhận thanh toán. Vui lòng thử lại.'];
        }
    }

    public function getPaymentTransactions(int $bookingId): array
    {
        return $this->connection->executeQuery(
            "SELECT pt.*, u.full_name AS recorder_name
             FROM booking_payment_transactions pt
             LEFT JOIN users u ON u.id = pt.recorded_by
             WHERE pt.booking_id = ?
             ORDER BY pt.created_at ASC, pt.id ASC",
            [$bookingId]
        )->fetchAllAssociative();
    }

    public function searchPaymentTransactions(array $filters = []): array
    {
        $where = [];
        $params = [];

        if (!empty($filters['q'])) {
            $query = '%' . trim((string)$filters['q']) . '%';
            $where[] = '(CAST(b.id AS CHAR) LIKE ? OR c.name LIKE ? OR c.phone LIKE ? OR pt.reference_code LIKE ?)';
            array_push($params, $query, $query, $query, $query);
        }
        if (!empty($filters['status']) && in_array($filters['status'], ['success', 'failed', 'refund'], true)) {
            $where[] = 'pt.status = ?';
            $params[] = $filters['status'];
        }
        if (!empty($filters['method']) && array_key_exists($filters['method'], self::getPaymentMethods())) {
            $where[] = 'pt.payment_method = ?';
            $params[] = $filters['method'];
        }
        if (!empty($filters['from_date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $filters['from_date'])) {
            $where[] = 'pt.created_at >= ?';
            $params[] = $filters['from_date'] . ' 00:00:00';
        }
        if (!empty($filters['to_date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $filters['to_date'])) {
            $where[] = 'pt.created_at <= ?';
            $params[] = $filters['to_date'] . ' 23:59:59';
        }

        $sql = "SELECT pt.*, b.total_price, b.paid_amount, b.payment_status,
                       b.booking_date, c.name AS customer_name, c.phone AS customer_phone,
                       p.name AS pitch_name, u.full_name AS recorder_name
                FROM booking_payment_transactions pt
                JOIN bookings b ON b.id = pt.booking_id
                LEFT JOIN customers c ON c.id = b.customer_id
                LEFT JOIN pitches p ON p.id = b.pitch_id
                LEFT JOIN users u ON u.id = pt.recorded_by";
        if ($where) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY pt.created_at DESC, pt.id DESC LIMIT 1000';

        return $this->connection->executeQuery($sql, $params)->fetchAllAssociative();
    }

    public function summarizePaymentTransactions(array $filters = []): array
    {
        $where = [];
        $params = [];
        if (!empty($filters['from_date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $filters['from_date'])) {
            $where[] = 'created_at >= ?';
            $params[] = $filters['from_date'] . ' 00:00:00';
        }
        if (!empty($filters['to_date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $filters['to_date'])) {
            $where[] = 'created_at <= ?';
            $params[] = $filters['to_date'] . ' 23:59:59';
        }
        $sql = "SELECT
                    COALESCE(SUM(CASE WHEN status = 'success' THEN amount ELSE 0 END), 0) AS total_received,
                    COALESCE(SUM(CASE WHEN status = 'refund' THEN amount ELSE 0 END), 0) AS total_refunded,
                    COALESCE(SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END), 0) AS failed_count,
                    COALESCE(SUM(CASE WHEN status = 'success' THEN 1 ELSE 0 END), 0) AS success_count,
                    COALESCE(SUM(CASE WHEN status = 'refund' THEN 1 ELSE 0 END), 0) AS refund_count
                FROM booking_payment_transactions";
        if ($where) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        return $this->connection->executeQuery($sql, $params)->fetchAssociative() ?: [];
    }

    public function recordFailedVnpayPayment(
        int $bookingId,
        float $amount,
        string $reference,
        string $reason
    ): void {
        $this->connection->executeStatement(
            "INSERT INTO booking_payment_transactions
                (booking_id, amount, payment_method, status, reference_code, note, created_at)
             VALUES (?, ?, 'vnpay', 'failed', ?, ?, NOW())
             ON DUPLICATE KEY UPDATE note = VALUES(note)",
            [$bookingId, $amount, $reference, mb_substr($reason, 0, 500)]
        );
    }

    public function recordVnpayDepositTransaction(
        int $bookingId,
        float $amount,
        string $reference,
        ?int $recordedBy = null
    ): void {
        $this->connection->executeStatement(
            "INSERT INTO booking_payment_transactions
                (booking_id, amount, payment_method, status, reference_code, note, recorded_by, created_at)
             VALUES (?, ?, 'vnpay', 'success', ?, 'VNPay xác nhận tiền đặt cọc', ?, NOW())
             ON DUPLICATE KEY UPDATE amount = VALUES(amount), status = VALUES(status)",
            [$bookingId, $amount, $reference, $recordedBy]
        );
    }

    public function recordRefundTransaction(
        int $bookingId,
        float $amount,
        string $reference,
        ?int $recordedBy = null
    ): void {
        $this->connection->executeStatement(
            "INSERT INTO booking_payment_transactions
                (booking_id, amount, payment_method, status, reference_code, note, recorded_by, created_at)
             VALUES (?, ?, 'vnpay', 'refund', ?, 'VNPay tiếp nhận yêu cầu hoàn tiền', ?, NOW())
             ON DUPLICATE KEY UPDATE amount = VALUES(amount), status = VALUES(status)",
            [$bookingId, $amount, $reference, $recordedBy]
        );
    }

    public function recordFailedVnpaySeriesPayment(
        int $seriesId,
        float $totalAmount,
        string $reference,
        string $reason
    ): void {
        $bookings = $this->connection->executeQuery(
            "SELECT id, deposit FROM {$this->table} WHERE series_id = ? ORDER BY booking_date ASC, id ASC",
            [$seriesId]
        )->fetchAllAssociative();
        $depositTotal = array_sum(array_map(
            static fn ($booking) => (float)$booking['deposit'],
            $bookings
        ));
        if (!$bookings || abs($depositTotal - $totalAmount) > 0.0001) {
            throw new \RuntimeException('Không thể đối chiếu tiền đặt cọc của lịch tháng.');
        }
        foreach ($bookings as $booking) {
            $this->recordFailedVnpayPayment(
                (int)$booking['id'],
                (float)$booking['deposit'],
                $reference,
                $reason . ' (giao dịch lịch tháng #' . $seriesId . ')'
            );
        }
    }

    public function recordVnpayDeposit(
        int $id,
        ?string $transactionNo = null,
        ?string $reference = null
    ): array
    {
        $this->connection->beginTransaction();
        try {
            $booking = $this->connection->executeQuery(
                "SELECT id, deposit, paid_amount, total_price, payment_method, status, booking_date, checkin_token
                 FROM {$this->table} WHERE id = ? FOR UPDATE",
                [$id]
            )->fetchAssociative();

            if (!$booking || $booking['payment_method'] !== 'vnpay' || (float)$booking['deposit'] <= 0) {
                $this->connection->rollBack();
                return ['success' => false, 'error' => 'Không tìm thấy thông tin đặt cọc VNPay hợp lệ.'];
            }
            if ($booking['status'] === self::STATUS_CANCELLED) {
                $this->connection->rollBack();
                return ['success' => false, 'error' => 'Lịch đặt đã bị hủy, không thể ghi nhận thanh toán.'];
            }

            $paid = (float)$booking['paid_amount'];
            $deposit = (float)$booking['deposit'];
            $firstConfirmation = $paid < $deposit;
            if ($firstConfirmation) {
                $paid = $deposit;
                $paymentStatus = self::calcPaymentStatus((float)$booking['total_price'], $deposit, $paid);
                $this->connection->executeStatement(
                    "UPDATE {$this->table}
                     SET paid_amount = ?, payment_status = ?,
                         vnpay_transaction_no = COALESCE(?, vnpay_transaction_no), updated_at = NOW()
                     WHERE id = ?",
                    [$paid, $paymentStatus, $transactionNo, $id]
                );
                $this->recordVnpayDepositTransaction(
                    $id,
                    $deposit,
                    'B' . $id . '_' . (string)($reference ?? $transactionNo ?? 'unknown')
                );
            } elseif ($transactionNo !== null) {
                $this->connection->executeStatement(
                    "UPDATE {$this->table} SET vnpay_transaction_no = ?, updated_at = NOW() WHERE id = ?",
                    [$transactionNo, $id]
                );
            }
            if ($booking['status'] === self::STATUS_PENDING && $deposit > 0 && $paid >= $deposit) {
                $this->confirmPendingBooking(
                    $id,
                    (string)$booking['booking_date'],
                    $booking['checkin_token'] !== null ? (string)$booking['checkin_token'] : null
                );
            }

            $this->connection->commit();
            return [
                'success' => true,
                'first_confirmation' => $firstConfirmation,
                'status_confirmed' => $statusConfirmed,
            ];
        } catch (\Throwable $e) {
            if ($this->connection->isTransactionActive()) {
                $this->connection->rollBack();
            }
            error_log('VNPay deposit update failed for booking #' . $id . ': ' . $e->getMessage());
            return ['success' => false, 'error' => 'Không thể cập nhật trạng thái thanh toán VNPay.'];
        }
    }

    private function confirmPendingBooking(int $id, string $bookingDate, ?string $checkinToken): bool
    {
        $token = $bookingDate >= date('Y-m-d')
            ? ($checkinToken ?: bin2hex(random_bytes(32)))
            : null;

        return $this->connection->executeStatement(
            "UPDATE {$this->table}
             SET status = ?, checkin_token = ?, updated_at = NOW()
             WHERE id = ? AND status = ?",
            [self::STATUS_CONFIRMED, $token, $id, self::STATUS_PENDING]
        ) > 0;
    }

    private function confirmPendingSeriesBookings(int $seriesId): bool
    {
        $updated = $this->connection->executeStatement(
            "UPDATE {$this->table}
             SET status = ?, updated_at = NOW()
             WHERE series_id = ? AND status = ?",
            [self::STATUS_CONFIRMED, $seriesId, self::STATUS_PENDING]
        );
        if ($updated > 0) {
            $this->connection->executeStatement(
                "UPDATE booking_series
                 SET checkin_token = COALESCE(checkin_token, ?)
                 WHERE id = ?",
                [bin2hex(random_bytes(32)), $seriesId]
            );
        }

        return $updated > 0;
    }

    public function changeStatus($id, $newStatus)
    {
        $booking = $this->find($id);
        if (!$booking) return ['success' => false, 'error' => 'Lịch đặt không tồn tại'];

        if ($newStatus === self::STATUS_COMPLETED) {
            $paid = (float)($booking['paid_amount'] ?? 0);
            $total = (float)($booking['total_price'] ?? 0);
            if ($paid + 0.001 < $total || $booking['payment_status'] !== self::PAY_PAID) {
                return [
                    'success' => false,
                    'error' => 'Chưa thể hoàn thành: vui lòng ghi nhận thanh toán đủ số tiền trước.',
                ];
            }
        }

        if ($newStatus === self::STATUS_CONFIRMED && !empty($booking['series_id'])) {
            $valid = $this->isValidStatusTransition($booking['status'], $newStatus);
            if (!$valid['ok']) {
                return ['success' => false, 'error' => $valid['message']];
            }

            $seriesId = (int)$booking['series_id'];
            $this->connection->beginTransaction();
            try {
                $seriesBookings = $this->connection->executeQuery(
                    "SELECT id, status FROM {$this->table} WHERE series_id = ? FOR UPDATE",
                    [$seriesId]
                )->fetchAllAssociative();
                if (!$seriesBookings) {
                    $this->connection->rollBack();
                    return ['success' => false, 'error' => 'Không tìm thấy các lịch trong gói đặt tháng.'];
                }

                foreach ($seriesBookings as $seriesBooking) {
                    if (in_array($seriesBooking['status'], [
                        self::STATUS_CONFIRMED,
                        self::STATUS_CANCELLED,
                    ], true)) {
                        continue;
                    }
                    $valid = $this->isValidStatusTransition($seriesBooking['status'], $newStatus);
                    if (!$valid['ok']) {
                        $this->connection->rollBack();
                        return ['success' => false, 'error' => $valid['message']];
                    }
                }

                $this->connection->executeStatement(
                    "UPDATE {$this->table}
                     SET status = ?, updated_at = NOW()
                     WHERE series_id = ? AND status = ?",
                    [$newStatus, $seriesId, self::STATUS_PENDING]
                );
                $seriesToken = bin2hex(random_bytes(32));
                $this->connection->executeStatement(
                    "UPDATE booking_series
                     SET checkin_token = COALESCE(checkin_token, ?)
                     WHERE id = ?",
                    [$seriesToken, $seriesId]
                );
                $this->connection->commit();
                return ['success' => true];
            } catch (\Throwable $e) {
                if ($this->connection->isTransactionActive()) {
                    $this->connection->rollBack();
                }
                error_log('Monthly booking confirmation failed for series #' . $seriesId . ': ' . $e->getMessage());
                return ['success' => false, 'error' => 'Không thể xác nhận gói đặt tháng. Vui lòng thử lại.'];
            }
        }

        $valid = $this->isValidStatusTransition($booking['status'], $newStatus);
        if (!$valid['ok']) {
            return ['success' => false, 'error' => $valid['message']];
        }

        $checkInToken = $newStatus === self::STATUS_CONFIRMED
            && $booking['booking_date'] >= date('Y-m-d')
            ? (!empty($booking['checkin_token'])
                ? (string)$booking['checkin_token']
                : bin2hex(random_bytes(32)))
            : null;
        $sql = "UPDATE {$this->table}
                SET status = ?, checkin_token = ?, updated_at = NOW()
                WHERE id = ?";
        $this->connection->executeStatement($sql, [$newStatus, $checkInToken, (int)$id]);
        return ['success' => true];
    }

    public function checkInToday(int $id, int $staffId, string $note): int
    {
        return $this->connection->executeStatement(
            "UPDATE {$this->table}
             SET status = ?, checked_in_at = NOW(), checked_in_by = ?, checkin_note = ?, updated_at = NOW()
             WHERE id = ? AND status = ? AND booking_date = ?
               AND payment_status IN (?, ?, ?)",
            [
                self::STATUS_IN_PROGRESS,
                $staffId,
                $note !== '' ? $note : null,
                $id,
                self::STATUS_CONFIRMED,
                date('Y-m-d'),
                self::PAY_DEPOSIT,
                self::PAY_PARTIAL,
                self::PAY_PAID,
            ]
        );
    }

    /**
     * Luồng trạng thái hợp lệ:
     *   pending     -> confirmed / cancelled
     *   confirmed   -> in_progress / cancelled
     *   in_progress -> completed
     *   completed   -> (không đổi)
     *   cancelled   -> (không đổi, ngoại lệ rollback thủ công ADMIN nếu cần)
     */
    public function isValidStatusTransition($old, $new)
    {
        if ($old === $new) return ['ok' => true];

        $map = [
            self::STATUS_PENDING     => [self::STATUS_CONFIRMED, self::STATUS_CANCELLED],
            self::STATUS_CONFIRMED   => [self::STATUS_IN_PROGRESS, self::STATUS_CANCELLED],
            self::STATUS_IN_PROGRESS => [self::STATUS_COMPLETED],
            self::STATUS_COMPLETED   => [],
            self::STATUS_CANCELLED   => [],
        ];

        $allowed = $map[$old] ?? [];
        if (in_array($new, $allowed)) return ['ok' => true];

        $names = self::getBookingStatuses();
        $oldN  = $names[$old] ?? $old;
        $newN  = $names[$new] ?? $new;
        $msg   = "Không thể chuyển trạng thái từ '{$oldN}' sang '{$newN}'. ";
        if (!empty($allowed)) {
            $allowedNames = array_map(function($s) use ($names) { return $names[$s] ?? $s; }, $allowed);
            $msg .= "Trạng thái hợp lệ tiếp theo: " . implode(", ", $allowedNames);
        } else {
            $msg .= "Không được phép thay đổi trạng thái.";
        }
        return ['ok' => false, 'message' => $msg];
    }

    public function delete($id)
    {
        $this->connection->beginTransaction();
        try {
            $booking = $this->connection->executeQuery(
                "SELECT id, status FROM {$this->table} WHERE id = ? FOR UPDATE",
                [(int)$id]
            )->fetchAssociative();
            if (!$booking) {
                $this->connection->commit();
                return 0;
            }

            if ($booking['status'] !== self::STATUS_CANCELLED) {
                $services = $this->connection->executeQuery(
                    "SELECT service_id, SUM(quantity) AS quantity
                     FROM booking_services WHERE booking_id = ?
                     GROUP BY service_id ORDER BY service_id ASC",
                    [(int)$id]
                )->fetchAllAssociative();
                foreach ($services as $service) {
                    $this->connection->executeStatement(
                        "UPDATE services SET stock = stock + ?, updated_at = NOW() WHERE id = ?",
                        [(int)$service['quantity'], (int)$service['service_id']]
                    );
                }
            }

            $deleted = $this->connection->executeStatement(
                "DELETE FROM {$this->table} WHERE id = ?",
                [(int)$id]
            );
            $this->connection->commit();
            return $deleted;
        } catch (\Throwable $e) {
            if ($this->connection->isTransactionActive()) {
                $this->connection->rollBack();
            }
            error_log('Booking deletion failed for #' . (int)$id . ': ' . $e->getMessage());
            throw $e;
        }
    }

    /* ------------------------- THỐNG KÊ (DASHBOARD) ------------------------- */

    public function countToday()
    {
        $sql = "SELECT COUNT(*) AS total FROM {$this->table} WHERE booking_date = CURDATE() AND status <> ?";
        $row = $this->connection->executeQuery($sql, [self::STATUS_CANCELLED])->fetchAssociative();
        return (int)($row['total'] ?? 0);
    }

    public function countByStatus($status, $date = null)
    {
        $sql = "SELECT COUNT(*) AS total FROM {$this->table} WHERE status = ?";
        $params = [$status];
        if ($date) {
            $sql .= " AND booking_date = ?";
            $params[] = $date;
        }
        $row = $this->connection->executeQuery($sql, $params)->fetchAssociative();
        return (int)($row['total'] ?? 0);
    }

    public function countPending($date = null)
    {
        return $this->countByStatus(self::STATUS_PENDING, $date);
    }
    public function countInProgress($date = null)
    {
        return $this->countByStatus(self::STATUS_IN_PROGRESS, $date);
    }
    public function countCompleted($date = null)
    {
        return $this->countByStatus(self::STATUS_COMPLETED, $date);
    }
    public function countCancelled($date = null)
    {
        return $this->countByStatus(self::STATUS_CANCELLED, $date);
    }

    public function revenue($fromDate = null, $toDate = null)
    {
        $sql = "SELECT COALESCE(SUM(CASE WHEN status <> ? THEN paid_amount ELSE 0 END),0) AS total_revenue,
                       COALESCE(SUM(CASE WHEN status <> ? THEN total_price ELSE 0 END),0) AS total_booked
                FROM {$this->table}
                WHERE 1=1";
        $params = [self::STATUS_CANCELLED, self::STATUS_CANCELLED];
        if ($fromDate) { $sql .= " AND booking_date >= ?"; $params[] = $fromDate; }
        if ($toDate)   { $sql .= " AND booking_date <= ?"; $params[] = $toDate; }
        $row = $this->connection->executeQuery($sql, $params)->fetchAssociative();
        return [
            'total_revenue' => (float)($row['total_revenue'] ?? 0),
            'total_booked'  => (float)($row['total_booked'] ?? 0),
        ];
    }

    public function todayRevenue()
    {
        return $this->revenue(date('Y-m-d'), date('Y-m-d'));
    }

    public function revenueSeries(string $fromDate, string $toDate): array
    {
        $sql = "SELECT booking_date,
                       COALESCE(SUM(CASE WHEN status <> ? THEN paid_amount ELSE 0 END), 0) AS total_revenue,
                       COALESCE(SUM(CASE WHEN status <> ? THEN total_price ELSE 0 END), 0) AS total_booked
                FROM {$this->table}
                WHERE booking_date >= ? AND booking_date <= ?
                GROUP BY booking_date
                ORDER BY booking_date ASC";
        $rows = $this->connection->executeQuery(
            $sql,
            [self::STATUS_CANCELLED, self::STATUS_CANCELLED, $fromDate, $toDate]
        )->fetchAllAssociative();

        $series = [];
        foreach ($rows as $row) {
            $series[$row['booking_date']] = [
                'total_revenue' => (float)$row['total_revenue'],
                'total_booked' => (float)$row['total_booked'],
            ];
        }
        return $series;
    }

    public function mostBookedPitches(int $limit = 10, string $fromDate = '', string $toDate = ''): array
    {
        $limit = max(1, min($limit, 50));
        $sql = "SELECT p.id, p.name, COUNT(b.id) AS booking_count,
                       COALESCE(SUM(b.total_price), 0) AS total_value
                FROM {$this->table} b
                INNER JOIN pitches p ON p.id = b.pitch_id
                WHERE b.status <> ?";
        $params = [self::STATUS_CANCELLED];
        if ($fromDate !== '') {
            $sql .= " AND b.booking_date >= ?";
            $params[] = $fromDate;
        }
        if ($toDate !== '') {
            $sql .= " AND b.booking_date <= ?";
            $params[] = $toDate;
        }
        $sql .= " GROUP BY p.id, p.name
                ORDER BY booking_count DESC, total_value DESC, p.id ASC
                LIMIT " . $limit;
        $rows = $this->connection->executeQuery($sql, $params)->fetchAllAssociative();

        foreach ($rows as &$row) {
            $row['booking_count'] = (int)$row['booking_count'];
            $row['total_value'] = (float)$row['total_value'];
        }
        unset($row);
        return $rows;
    }

    public function mostBookedHours(int $limit = 24, string $fromDate = '', string $toDate = ''): array
    {
        $limit = max(1, min($limit, 24));
        $sql = "SELECT HOUR(b.start_time) AS hour_value,
                       COUNT(*) AS booking_count,
                       COALESCE(SUM(TIME_TO_SEC(TIMEDIFF(b.end_time, b.start_time)) / 3600), 0) AS total_hours
                FROM {$this->table} b
                WHERE b.status <> ?";
        $params = [self::STATUS_CANCELLED];
        if ($fromDate !== '') {
            $sql .= " AND b.booking_date >= ?";
            $params[] = $fromDate;
        }
        if ($toDate !== '') {
            $sql .= " AND b.booking_date <= ?";
            $params[] = $toDate;
        }
        $sql .= " GROUP BY HOUR(b.start_time)
                ORDER BY booking_count DESC, hour_value ASC
                LIMIT " . $limit;
        $rows = $this->connection->executeQuery($sql, $params)->fetchAllAssociative();

        foreach ($rows as &$row) {
            $row['booking_count'] = (int)$row['booking_count'];
            $row['hour_value'] = (int)$row['hour_value'];
            $row['total_hours'] = (float)$row['total_hours'];
        }
        unset($row);
        return $rows;
    }

    public function countPitchesCurrentlyFree($date, $timeNow, $pitchModel)
    {
        $pitches = $pitchModel->all('active');
        $busy    = [];
        foreach ($pitches as $p) {
            $rows = $this->getByPitchAndDate((int)$p['id'], $date, false);
            foreach ($rows as $b) {
                if ($timeNow >= $b['start_time'] && $timeNow < $b['end_time']) {
                    $busy[] = (int)$p['id'];
                    break;
                }
            }
        }
        return count($pitches) - count(array_unique($busy));
    }
}
