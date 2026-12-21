<?php

namespace App\Models;

use App\Model;

class PitchMergeRequest extends Model
{
    public function create(int $userId, array $data): array
    {
        try {
            $this->connection->executeStatement(
                "INSERT INTO pitch_merge_requests
                    (user_id, customer_name, customer_phone, customer_email, merge_date,
                     start_time, end_time, note, status, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending', NOW())",
                [
                    $userId,
                    $data['customer_name'],
                    $data['customer_phone'],
                    $data['customer_email'] ?: null,
                    $data['merge_date'],
                    $data['start_time'],
                    $data['end_time'],
                    $data['note'] ?: null,
                ]
            );

            return ['success' => true, 'id' => (int)$this->connection->lastInsertId()];
        } catch (\Throwable $e) {
            error_log('Pitch merge request creation failed: ' . $e->getMessage());
            return ['success' => false, 'error' => 'Không thể gửi yêu cầu lúc này. Vui lòng thử lại.'];
        }
    }

    public function forUser(int $userId): array
    {
        return $this->connection->executeQuery(
            "SELECT r.*, pm.merged_pitch_id, p.name AS merged_name, p.price_per_hour,
                    rb.id AS booking_id, rb.status AS booking_status,
                    rb.payment_status AS booking_payment_status
             FROM pitch_merge_requests r
             LEFT JOIN pitch_merges pm ON pm.id = r.pitch_merge_id
             LEFT JOIN pitches p ON p.id = pm.merged_pitch_id
             LEFT JOIN bookings rb ON rb.id = (
                 SELECT b.id
                 FROM bookings b
                 JOIN customers c ON c.id = b.customer_id
                 WHERE b.pitch_id = pm.merged_pitch_id
                   AND b.booking_date = r.merge_date
                   AND b.start_time < r.end_time AND b.end_time > r.start_time
                   AND b.status <> 'cancelled' AND c.phone = r.customer_phone
                 ORDER BY b.id DESC
                 LIMIT 1
             )
             WHERE r.user_id = ?
             ORDER BY r.created_at DESC, r.id DESC",
            [$userId]
        )->fetchAllAssociative();
    }

    public function allForAdmin(): array
    {
        return $this->connection->executeQuery(
            "SELECT r.*, pm.merged_pitch_id, p.name AS merged_name, p.price_per_hour
             FROM pitch_merge_requests r
             LEFT JOIN pitch_merges pm ON pm.id = r.pitch_merge_id
             LEFT JOIN pitches p ON p.id = pm.merged_pitch_id
             ORDER BY FIELD(r.status, 'pending', 'matched', 'cancelled'),
                      r.merge_date ASC, r.start_time ASC, r.id ASC"
        )->fetchAllAssociative();
    }

    public function reject(int $requestId): array
    {
        $updated = $this->connection->executeStatement(
            "UPDATE pitch_merge_requests
             SET status = 'cancelled', updated_at = NOW()
             WHERE id = ? AND status = 'pending'",
            [$requestId]
        );

        if ($updated !== 1) {
            return ['success' => false, 'error' => 'Yêu cầu không tồn tại hoặc đã được xử lý.'];
        }

        $userId = $this->connection->executeQuery(
            'SELECT user_id FROM pitch_merge_requests WHERE id = ?',
            [$requestId]
        )->fetchOne();

        return ['success' => true, 'user_id' => (int)$userId];
    }
}
