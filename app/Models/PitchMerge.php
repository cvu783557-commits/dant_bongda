<?php

namespace App\Models;

use App\Model;

class PitchMerge extends Model
{
    public function eligiblePitches(): array
    {
        $pitches = $this->connection->executeQuery(
            "SELECT id, name, type, price_per_hour, address, field_count
             FROM pitches
             WHERE status = 'active' AND is_merged = 0 AND type IN (5, 7)
             ORDER BY address, name, id"
        )->fetchAllAssociative();
        $courts = [];
        foreach ($pitches as $pitch) {
            $fieldCount = max(1, (int)$pitch['field_count']);
            for ($courtNumber = 1; $courtNumber <= $fieldCount; $courtNumber++) {
                $courts[] = [
                    'id' => (int)$pitch['id'],
                    'court_number' => $courtNumber,
                    'name' => $pitch['name'] . ' - Sân ' . $courtNumber,
                    'type' => (int)$pitch['type'],
                    'price_per_hour' => (int)$pitch['price_per_hour'],
                    'address' => $pitch['address'],
                    'field_count' => $fieldCount,
                ];
            }
        }
        return $courts;
    }

    public function pitchesForWindow(string $date, string $startTime, string $endTime): array
    {
        $pitches = $this->connection->executeQuery(
            "SELECT p.id, p.name, p.type, p.price_per_hour, p.address, p.field_count
             FROM pitches p
             WHERE p.status = 'active' AND p.is_merged = 0 AND p.type = 7
             ORDER BY p.address, p.name, p.id"
        )->fetchAllAssociative();
        $courts = [];
        $selectedAddress = '';
        foreach ($pitches as $pitch) {
            $fieldCount = max(1, (int)$pitch['field_count']);
            for ($courtNumber = 1; $courtNumber <= $fieldCount; $courtNumber++) {
                if ($selectedAddress === '') {
                    $selectedAddress = trim((string)$pitch['address']);
                }
                if ($selectedAddress === '' || trim((string)$pitch['address']) !== $selectedAddress) {
                    continue;
                }
                if (count($courts) >= 2) {
                    break 2;
                }
                $booking = $this->connection->executeQuery(
                    "SELECT id FROM bookings
                     WHERE pitch_id = ? AND court_number = ? AND booking_date = ?
                       AND status <> 'cancelled' AND start_time < ? AND end_time > ?
                     LIMIT 1",
                    [(int)$pitch['id'], $courtNumber, $date, $endTime, $startTime]
                )->fetchAssociative();
                $lock = $this->connection->executeQuery(
                    "SELECT id FROM pitch_locks
                     WHERE pitch_id = ? AND court_number = ? AND lock_date = ?
                       AND start_time < ? AND end_time > ?
                     LIMIT 1",
                    [(int)$pitch['id'], $courtNumber, $date, $endTime, $startTime]
                )->fetchAssociative();
                $courts[] = [
                    'id' => (int)$pitch['id'],
                    'court_number' => $courtNumber,
                    'name' => $pitch['name'] . ' - Sân ' . $courtNumber,
                    'type' => (int)$pitch['type'],
                    'price_per_hour' => (int)$pitch['price_per_hour'],
                    'address' => $pitch['address'],
                    'field_count' => $fieldCount,
                    'is_available' => !$booking && !$lock ? 1 : 0,
                ];
            }
        }
        return $courts;
    }

    public function all(): array
    {
        return $this->connection->executeQuery(
            "SELECT pm.id, pm.merged_pitch_id, pm.merge_date, pm.start_time, pm.end_time,
                    pm.status, pm.created_at, p.name AS merged_name, p.type,
                    p.price_per_hour, p.address,
                    GROUP_CONCAT(CONCAT(cp.name, ' - Sân ', pmc.court_number)
                        ORDER BY cp.id, pmc.court_number SEPARATOR ', ') AS component_names,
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
        $componentKeys = array_values(array_unique(array_map(
            static function ($value) {
                if (is_string($value) && preg_match('/^(\d+):(\d+)$/', $value, $matches)) {
                    return (int)$matches[1] . ':' . (int)$matches[2];
                }
                return (string)(is_scalar($value) ? (int)$value : 0) . ':1';
            },
            $data['pitch_ids'] ?? []
        )));
        $pitchIds = array_values(array_unique(array_map(
            static fn ($key) => (int)substr($key, 0, strpos($key, ':')),
            $componentKeys
        )));
        if (count($componentKeys) < 2) {
            return ['success' => false, 'error' => 'Chọn ít nhất hai sân để ghép.'];
        }
        $mergedType = (string)($data['merged_type'] ?? 'sum');
        if (!in_array($mergedType, ['sum', '11'], true)) {
            return ['success' => false, 'error' => 'Loại sân ghép không hợp lệ.'];
        }
        if ($mergedType === '11' && count($componentKeys) !== 2) {
            return ['success' => false, 'error' => 'Chế độ sân 11 người cần chọn đúng hai sân thành phần.'];
        }

        $this->connection->beginTransaction();
        try {
            sort($pitchIds);
            $placeholders = implode(',', array_fill(0, count($pitchIds), '?'));
            $pitches = $this->connection->executeQuery(
                "SELECT id, name, type, price_per_hour, address, opening_time, closing_time, field_count
                 FROM pitches
                 WHERE id IN ({$placeholders}) AND status = 'active'
                   AND is_merged = 0 AND type IN (5, 7)
                 ORDER BY id
                 FOR UPDATE",
                $pitchIds
            )->fetchAllAssociative();

            if (count($pitches) !== count($pitchIds)) {
                throw new \RuntimeException('Một sân đã ngừng hoạt động hoặc không thể ghép.');
            }
            $pitchByIdForCourts = [];
            foreach ($pitches as $pitch) {
                $pitchByIdForCourts[(int)$pitch['id']] = $pitch;
            }
            foreach ($componentKeys as $key) {
                [$pitchId, $courtNumber] = array_map('intval', explode(':', $key));
                $pitch = $pitchByIdForCourts[$pitchId] ?? null;
                if (!$pitch || $courtNumber < 1 || $courtNumber > max(1, (int)$pitch['field_count'])) {
                    throw new \RuntimeException('Sân con được chọn không tồn tại.');
                }
            }

            $address = trim((string)$pitches[0]['address']);
            if ($address === '') {
                throw new \RuntimeException('Chỉ ghép được các sân cùng địa chỉ.');
            }

            $capacity = 0;
            $basePrice = 0;
            $componentNames = [];
            $startTime = substr((string)$data['start_time'], 0, 5);
            $endTime = substr((string)$data['end_time'], 0, 5);
            foreach ($pitches as $pitch) {
                if (trim((string)$pitch['address']) !== $address) {
                    throw new \RuntimeException('Các sân được ghép phải cùng địa chỉ.');
                }

                $opening = substr((string)$pitch['opening_time'], 0, 5);
                $closing = substr((string)$pitch['closing_time'], 0, 5);
                if ($startTime < $opening || $endTime > $closing) {
                    throw new \RuntimeException('Khung giờ ghép phải nằm trong giờ hoạt động của tất cả sân.');
                }

            }
            foreach ($componentKeys as $key) {
                [$pitchId, $courtNumber] = array_map('intval', explode(':', $key));
                $pitch = $pitchByIdForCourts[$pitchId];
                $capacity += (int)$pitch['type'];
                $basePrice += (float)$pitch['price_per_hour'];
                $componentNames[] = $pitch['name'] . ' - Sân ' . $courtNumber;
            }
            if ($mergedType === '11') {
                $types = [];
                foreach ($componentKeys as $key) {
                    $pitchId = (int)substr($key, 0, strpos($key, ':'));
                    $types[] = (int)$pitchByIdForCourts[$pitchId]['type'];
                }
                sort($types);
                if ($types !== [7, 7]) {
                    throw new \RuntimeException('Sân 11 người bắt buộc ghép đúng hai sân 7 người.');
                }
                $capacity = 11;
            }

            if ($capacity > 127) {
                throw new \RuntimeException('Tổng sức chứa sân ghép vượt giới hạn cho phép.');
            }

            $conflictingComponents = [];
            foreach ($componentKeys as $key) {
                [$pitchId, $courtNumber] = array_map('intval', explode(':', $key));
                $overlap = $this->connection->executeQuery(
                    "SELECT id FROM bookings
                     WHERE pitch_id = ? AND court_number = ? AND booking_date = ?
                       AND status <> 'cancelled' AND start_time < ? AND end_time > ?
                     LIMIT 1",
                    [$pitchId, $courtNumber, $data['merge_date'], $data['end_time'], $data['start_time']]
                )->fetchAssociative();
                if ($overlap) {
                    $pitch = $pitchByIdForCourts[$pitchId];
                    $conflictingComponents[$key] = $pitch['name'] . ' - Sân ' . $courtNumber . ' (đã được đặt)';
                    continue;
                }

                $lock = $this->connection->executeQuery(
                    "SELECT id FROM pitch_locks
                     WHERE pitch_id = ? AND court_number = ? AND lock_date = ?
                       AND start_time < ? AND end_time > ?
                     LIMIT 1",
                    [$pitchId, $courtNumber, $data['merge_date'], $data['end_time'], $data['start_time']]
                )->fetchAssociative();
                if ($lock) {
                    $pitch = $pitchByIdForCourts[$pitchId];
                    $conflictingComponents[$key] = $pitch['name'] . ' - Sân ' . $courtNumber . ' (đang khóa)';
                }
            }
            if ($conflictingComponents) {
                if ($mergedType === '11' && count($conflictingComponents) === 2) {
                    throw new \RuntimeException('Cả hai sân 7 người thành phần đều đã được đặt hoặc khóa trong khung giờ này. Vui lòng khách đổi khung giờ; không thể đổi sang sân ghép khác.');
                }
                throw new \RuntimeException(
                    implode(', ', array_values($conflictingComponents))
                    . ' đã có lịch trùng. Vui lòng đổi khung giờ ghép; sân 11 bắt buộc ghép hai sân 7 người.'
                );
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

            foreach ($componentKeys as $key) {
                [$componentId, $courtNumber] = array_map('intval', explode(':', $key));
                $this->connection->executeStatement(
                    'INSERT INTO pitch_merge_components (merge_id, pitch_id, court_number) VALUES (?, ?, ?)',
                    [$mergeId, $componentId, $courtNumber]
                );
            }
            foreach ($componentKeys as $key) {
                [$componentId, $courtNumber] = array_map('intval', explode(':', $key));
                $this->connection->executeStatement(
                    "INSERT INTO pitch_locks
                        (pitch_id, court_number, lock_date, start_time, end_time, reason,
                         pitch_merge_id, created_by, created_at, updated_at)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())",
                    [
                        $componentId,
                        $courtNumber,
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

}
