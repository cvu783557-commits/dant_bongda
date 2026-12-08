<?php

namespace App\Models;

use App\Model;

class PitchMerge extends Model
{
    public function eligiblePitches(): array
    {
        return $this->connection->executeQuery(
            "SELECT id, name, type, price_per_hour, address
             FROM pitches
             WHERE status = 'active' AND is_merged = 0 AND field_count = 1
             ORDER BY address, name, id"
        )->fetchAllAssociative();
    }

    public function pitchesForWindow(string $date, string $startTime, string $endTime): array
    {
        return $this->connection->executeQuery(
            "SELECT p.id, p.name, p.type, p.price_per_hour, p.address,
                    NOT EXISTS (
                        SELECT 1 FROM bookings b
                        WHERE b.pitch_id = p.id AND b.court_number = 1
                          AND b.booking_date = ? AND b.status <> 'cancelled'
                          AND b.start_time < ? AND b.end_time > ?
                    ) AND NOT EXISTS (
                        SELECT 1 FROM pitch_locks l
                        WHERE l.pitch_id = p.id AND l.court_number = 1
                          AND l.lock_date = ? AND l.start_time < ? AND l.end_time > ?
                    ) AS is_available
             FROM pitches p
             WHERE p.status = 'active' AND p.is_merged = 0 AND p.field_count = 1
             ORDER BY p.address, p.name, p.id",
            [$date, $endTime, $startTime, $date, $endTime, $startTime]
        )->fetchAllAssociative();
    }

    public function all(): array
    {
        return $this->connection->executeQuery(
            "SELECT pm.id, pm.merged_pitch_id, pm.merge_date, pm.start_time, pm.end_time,
                    pm.status, pm.created_at, p.name AS merged_name, p.type,
                    p.price_per_hour, p.address,
                    GROUP_CONCAT(cp.name ORDER BY cp.id SEPARATOR ', ') AS component_names,
                    COUNT(DISTINCT b.id) AS active_bookings
             FROM pitch_merges pm
             JOIN pitches p ON p.id = pm.merged_pitch_id
             JOIN pitch_merge_components pmc ON pmc.merge_id = pm.id
             JOIN pitches cp ON cp.id = pmc.pitch_id
             LEFT JOIN bookings b ON b.pitch_id = pm.merged_pitch_id
                 AND b.booking_date = pm.merge_date AND b.status <> 'cancelled'
             GROUP BY pm.id, p.id
             ORDER BY pm.merge_date DESC, pm.start_time DESC, pm.id DESC"
        )->fetchAllAssociative();
    }

    public function findActiveByPitchAndDate(int $pitchId, string $date): ?array
    {
        $row = $this->connection->executeQuery(
            "SELECT pm.*, p.name AS merged_name, p.type, p.price_per_hour, p.address
             FROM pitch_merges pm
             JOIN pitches p ON p.id = pm.merged_pitch_id
             WHERE pm.merged_pitch_id = ? AND pm.merge_date = ?
               AND pm.status = 'active' AND p.status = 'active'
             LIMIT 1",
            [$pitchId, $date]
        )->fetchAssociative();

        return $row ?: null;
    }

    public function findActiveByPitch(int $pitchId): ?array
    {
        $row = $this->connection->executeQuery(
            "SELECT pm.*, p.name AS merged_name, p.type, p.price_per_hour, p.address
             FROM pitch_merges pm
             JOIN pitches p ON p.id = pm.merged_pitch_id
             WHERE pm.merged_pitch_id = ? AND pm.status = 'active' AND p.status = 'active'
             ORDER BY pm.merge_date ASC
             LIMIT 1",
            [$pitchId]
        )->fetchAssociative();

        return $row ?: null;
    }

    public function create(array $data, int $createdBy, ?int $reservedForUserId = null): array
    {
        $pitchIds = array_values(array_unique(array_map('intval', $data['pitch_ids'] ?? [])));
        if (count($pitchIds) < 2) {
            return ['success' => false, 'error' => 'Chọn ít nhất hai sân để ghép.'];
        }
        $mergedType = (string)($data['merged_type'] ?? 'sum');
        if (!in_array($mergedType, ['sum', '11'], true)) {
            return ['success' => false, 'error' => 'Loại sân ghép không hợp lệ.'];
        }
        if ($mergedType === '11' && count($pitchIds) !== 2) {
            return ['success' => false, 'error' => 'Chế độ sân 11 người cần chọn đúng hai sân thành phần.'];
        }

        $this->connection->beginTransaction();
        try {
            sort($pitchIds);
            $placeholders = implode(',', array_fill(0, count($pitchIds), '?'));
            $pitches = $this->connection->executeQuery(
                "SELECT id, name, type, price_per_hour, address, opening_time, closing_time
                 FROM pitches
                 WHERE id IN ({$placeholders}) AND status = 'active'
                   AND is_merged = 0 AND field_count = 1
                 ORDER BY id
                 FOR UPDATE",
                $pitchIds
            )->fetchAllAssociative();

            if (count($pitches) !== count($pitchIds)) {
                throw new \RuntimeException('Một sân đã ngừng hoạt động hoặc không thể ghép.');
            }

            $address = trim((string)$pitches[0]['address']);
            if ($address === '') {
                throw new \RuntimeException('Chỉ ghép được các sân cùng địa chỉ.');
            }

            $capacity = 0;
            $basePrice = 0;
            $componentNames = [];
            foreach ($pitches as $pitch) {
                if (trim((string)$pitch['address']) !== $address) {
                    throw new \RuntimeException('Các sân được ghép phải cùng địa chỉ.');
                }

                $opening = substr($pitch['opening_time'], 0, 5);
                $closing = substr($pitch['closing_time'], 0, 5);
                if ($data['start_time'] < $opening || $data['end_time'] > $closing) {
                    throw new \RuntimeException('Khung giờ ghép phải nằm trong giờ hoạt động của tất cả sân.');
                }

                $capacity += (int)$pitch['type'];
                $basePrice += (float)$pitch['price_per_hour'];
                $componentNames[] = $pitch['name'];
            }
            if ($mergedType === '11') {
                $capacity = 11;
            }

            if ($capacity > 127) {
                throw new \RuntimeException('Tổng sức chứa sân ghép vượt giới hạn cho phép.');
            }

            foreach ($pitches as $pitch) {
                $overlap = $this->connection->executeQuery(
                    "SELECT id FROM bookings
                     WHERE pitch_id = ? AND court_number = 1 AND booking_date = ?
                       AND status <> 'cancelled' AND start_time < ? AND end_time > ?
                     LIMIT 1",
                    [(int)$pitch['id'], $data['merge_date'], $data['end_time'], $data['start_time']]
                )->fetchAssociative();
                if ($overlap) {
                    throw new \RuntimeException('Một sân đã có lịch đặt trong khung giờ này.');
                }

                $lock = $this->connection->executeQuery(
                    "SELECT id FROM pitch_locks
                     WHERE pitch_id = ? AND court_number = 1 AND lock_date = ?
                       AND start_time < ? AND end_time > ?
                     LIMIT 1",
                    [(int)$pitch['id'], $data['merge_date'], $data['end_time'], $data['start_time']]
                )->fetchAssociative();
                if ($lock) {
                    throw new \RuntimeException('Một sân đã bị khóa trong khung giờ này.');
                }
            }

            $name = trim((string)$data['name']);
            if ($name === '') {
                $name = 'Sân ghép: ' . implode(' + ', $componentNames);
            }
            if (mb_strlen($name, 'UTF-8') > 100) {
                throw new \RuntimeException('Tên sân ghép không được vượt quá 100 ký tự.');
            }
            $price = isset($data['price_per_hour']) && $data['price_per_hour'] !== ''
                ? (int)$data['price_per_hour']
                : (int)$basePrice;
            if ($price < 0) {
                throw new \RuntimeException('Giá sân ghép không hợp lệ.');
            }

            $this->connection->executeStatement(
                "INSERT INTO pitches
                    (name, type, price_per_hour, description, address, opening_time,
                     closing_time, field_count, status, is_merged, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, 1, 'active', 1, NOW())",
                [
                    $name,
                    $capacity,
                    $price,
                    'Sân ghép tạm từ: ' . implode(', ', $componentNames),
                    $address,
                    $data['start_time'],
                    $data['end_time'],
                ]
            );
            $mergedPitchId = (int)$this->connection->lastInsertId();

            $this->connection->executeStatement(
                "INSERT INTO pitch_merges
                    (merged_pitch_id, merge_date, start_time, end_time, created_by, reserved_for_user_id)
                 VALUES (?, ?, ?, ?, ?, ?)",
                [
                    $mergedPitchId,
                    $data['merge_date'],
                    $data['start_time'],
                    $data['end_time'],
                    $createdBy,
                    $reservedForUserId,
                ]
            );
            $mergeId = (int)$this->connection->lastInsertId();

            foreach ($pitches as $pitch) {
                $componentId = (int)$pitch['id'];
                $this->connection->executeStatement(
                    'INSERT INTO pitch_merge_components (merge_id, pitch_id) VALUES (?, ?)',
                    [$mergeId, $componentId]
                );
                $this->connection->executeStatement(
                    "INSERT INTO pitch_locks
                        (pitch_id, court_number, lock_date, start_time, end_time, reason,
                         pitch_merge_id, created_by, created_at, updated_at)
                     VALUES (?, 1, ?, ?, ?, ?, ?, ?, NOW(), NOW())",
                    [
                        $componentId,
                        $data['merge_date'],
                        $data['start_time'],
                        $data['end_time'],
                        'Đang ghép sân #' . $mergeId,
                        $mergeId,
                        $createdBy,
                    ]
                );
            }

            $this->connection->commit();
            return [
                'success' => true,
                'id' => $mergeId,
                'merged_pitch_id' => $mergedPitchId,
                'name' => $name,
                'price_per_hour' => $price,
                'capacity' => $capacity,
            ];
        } catch (\Throwable $e) {
            if ($this->connection->isTransactionActive()) {
                $this->connection->rollBack();
            }
            if (!($e instanceof \RuntimeException)) {
                error_log('Pitch merge creation failed: ' . $e->getMessage());
            }
            return [
                'success' => false,
                'error' => $e instanceof \RuntimeException
                    ? $e->getMessage()
                    : 'Không thể tạo lịch ghép sân. Vui lòng thử lại.',
            ];
        }
    }

    public function assignRequest(int $requestId, array $data, int $createdBy): array
    {
        $this->connection->beginTransaction();
        try {
            $request = $this->connection->executeQuery(
                'SELECT * FROM pitch_merge_requests WHERE id = ? FOR UPDATE',
                [$requestId]
            )->fetchAssociative();
            if (!$request || $request['status'] !== 'pending') {
                throw new \RuntimeException('Yêu cầu không tồn tại hoặc đã được xử lý.');
            }
            if ($request['merge_date'] < date('Y-m-d')
                || ($request['merge_date'] === date('Y-m-d')
                    && $request['start_time'] <= date('H:i:s'))) {
                throw new \RuntimeException('Khung giờ yêu cầu đã bắt đầu hoặc đã qua.');
            }
            $price = (int)($data['price_per_hour'] ?? 0);
            $duration = (strtotime($request['end_time']) - strtotime($request['start_time'])) / 3600;
            if ((int)ceil($price * $duration * 0.30) < 5000) {
                throw new \RuntimeException('Giá sân phải đủ để tiền cọc 30% đạt tối thiểu 5.000 ₫.');
            }

            $result = $this->create([
                'pitch_ids' => $data['pitch_ids'] ?? [],
                'merged_type' => '11',
                'name' => $data['name'] ?? '',
                'merge_date' => $request['merge_date'],
                'start_time' => $request['start_time'],
                'end_time' => $request['end_time'],
                'price_per_hour' => $data['price_per_hour'] ?? '',
            ], $createdBy, (int)$request['user_id']);
            if (!$result['success']) {
                throw new \RuntimeException($result['error']);
            }

            $this->connection->executeStatement(
                "UPDATE pitch_merge_requests
                 SET status = 'matched', pitch_merge_id = ?, updated_at = NOW()
                 WHERE id = ?",
                [$result['id'], $requestId]
            );
            $this->connection->commit();
            $result['user_id'] = (int)$request['user_id'];
            return $result;
        } catch (\Throwable $e) {
            if ($this->connection->isTransactionActive()) {
                $this->connection->rollBack();
            }
            if (!($e instanceof \RuntimeException)) {
                error_log('Pitch merge request assignment failed: ' . $e->getMessage());
            }
            return [
                'success' => false,
                'error' => $e instanceof \RuntimeException
                    ? $e->getMessage()
                    : 'Không thể ghép sân cho yêu cầu này. Vui lòng thử lại.',
            ];
        }
    }

    public function cancel(int $mergeId): array
    {
        $this->connection->beginTransaction();
        try {
            $merge = $this->connection->executeQuery(
                "SELECT * FROM pitch_merges WHERE id = ? FOR UPDATE",
                [$mergeId]
            )->fetchAssociative();
            if (!$merge || $merge['status'] !== 'active') {
                throw new \RuntimeException('Lịch ghép không tồn tại hoặc đã hủy.');
            }

            $this->connection->executeQuery(
                'SELECT id FROM pitches WHERE id = ? FOR UPDATE',
                [(int)$merge['merged_pitch_id']]
            );
            $bookings = $this->connection->executeQuery(
                "SELECT id FROM bookings
                 WHERE pitch_id = ? AND booking_date = ?
                   AND status IN ('pending','confirmed','in_progress')
                   AND start_time < ? AND end_time > ?
                 LIMIT 1 FOR UPDATE",
                [
                    (int)$merge['merged_pitch_id'],
                    $merge['merge_date'],
                    $merge['end_time'],
                    $merge['start_time'],
                ]
            )->fetchAssociative();
            if ($bookings) {
                throw new \RuntimeException('Không thể hủy lịch ghép vì đã có booking đang hiệu lực.');
            }

            $this->connection->executeStatement(
                "UPDATE pitch_merges SET status = 'cancelled', updated_at = NOW() WHERE id = ?",
                [$mergeId]
            );
            $this->connection->executeStatement(
                "UPDATE pitches SET status = 'inactive'
                 WHERE id = ? AND is_merged = 1",
                [(int)$merge['merged_pitch_id']]
            );
            $this->connection->executeStatement(
                'DELETE FROM pitch_locks WHERE pitch_merge_id = ?',
                [$mergeId]
            );
            $this->connection->executeStatement(
                "UPDATE pitch_merge_requests SET status = 'cancelled', updated_at = NOW()
                 WHERE pitch_merge_id = ? AND status = 'matched'",
                [$mergeId]
            );

            $this->connection->commit();
            return ['success' => true];
        } catch (\Throwable $e) {
            if ($this->connection->isTransactionActive()) {
                $this->connection->rollBack();
            }
            if (!($e instanceof \RuntimeException)) {
                error_log('Pitch merge cancellation failed: ' . $e->getMessage());
            }
            return [
                'success' => false,
                'error' => $e instanceof \RuntimeException
                    ? $e->getMessage()
                    : 'Không thể hủy lịch ghép. Vui lòng thử lại.',
            ];
        }
    }

}
