<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Cập nhật đơn đặt sân</title>
</head>
<body style="margin:0;padding:0;background:#f1f5f9;font-family:'Segoe UI',Tahoma,Arial,sans-serif;color:#1f2937;">
    <div style="max-width:640px;margin:0 auto;padding:24px;">
        <div style="background:#2563eb;color:#ffffff;border-radius:12px 12px 0 0;padding:24px 28px;">
            <div style="font-size:13px;letter-spacing:1px;text-transform:uppercase;opacity:.85;"><?php echo e($siteName); ?></div>
            <div style="font-size:22px;font-weight:700;margin-top:6px;">Cập nhật đơn đặt sân</div>
            <div style="font-size:14px;margin-top:6px;opacity:.9;"><?php echo e($statusLabel); ?></div>
        </div>

        <div style="background:#ffffff;padding:28px;">
            <p style="margin:0 0 16px;font-size:15px;">
                Xin chào <strong><?php echo e($booking['customer_name'] ?? 'Quý khách'); ?></strong>,
            </p>
            <p style="margin:0 0 20px;font-size:14px;line-height:1.6;"><?php echo e($statusMessage); ?></p>

            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;font-size:14px;">
                <tr>
                    <td style="padding:10px 0;border-bottom:1px solid #e5e7eb;color:#6b7280;">Mã đơn đặt sân</td>
                    <td style="padding:10px 0;border-bottom:1px solid #e5e7eb;text-align:right;font-weight:600;"><?php echo e(bookingCode((int)$booking['id'])); ?></td>
                </tr>
                <tr>
                    <td style="padding:10px 0;border-bottom:1px solid #e5e7eb;color:#6b7280;">Trạng thái</td>
                    <td style="padding:10px 0;border-bottom:1px solid #e5e7eb;text-align:right;font-weight:600;"><?php echo e($statusLabel); ?></td>
                </tr>
                <tr>
                    <td style="padding:10px 0;border-bottom:1px solid #e5e7eb;color:#6b7280;">Sân</td>
                    <td style="padding:10px 0;border-bottom:1px solid #e5e7eb;text-align:right;"><?php echo e($booking['pitch_name'] ?? ''); ?></td>
                </tr>
                <tr>
                    <td style="padding:10px 0;border-bottom:1px solid #e5e7eb;color:#6b7280;">Ngày đặt</td>
                    <td style="padding:10px 0;border-bottom:1px solid #e5e7eb;text-align:right;"><?php echo e(formatDate($booking['booking_date'] ?? '')); ?></td>
                </tr>
                <tr>
                    <td style="padding:10px 0;border-bottom:1px solid #e5e7eb;color:#6b7280;">Khung giờ</td>
                    <td style="padding:10px 0;border-bottom:1px solid #e5e7eb;text-align:right;">
                        <?php echo e(formatTime($booking['start_time'] ?? '')); ?> - <?php echo e(formatTime($booking['end_time'] ?? '')); ?>
                    </td>
                </tr>
                <?php if ($reason !== ''): ?>
                <tr>
                    <td style="padding:10px 0;border-bottom:1px solid #e5e7eb;color:#6b7280;">Lý do hủy</td>
                    <td style="padding:10px 0;border-bottom:1px solid #e5e7eb;text-align:right;"><?php echo e($reason); ?></td>
                </tr>
                <?php endif; ?>
            </table>

            <?php if (!empty($qrImageUrl) && $statusLabel === 'Đã xác nhận'): ?>
            <div style="margin-top:24px;padding:18px;border:1px solid #bfdbfe;background:#eff6ff;border-radius:10px;text-align:center;">
                <div style="font-size:15px;font-weight:700;color:#1d4ed8;margin-bottom:10px;">
                    Mã QR check-in
                </div>
                <img src="<?php echo e($qrImageUrl); ?>"
                     alt="QR check-in đặt sân"
                     width="300"
                     height="300"
                     style="display:block;width:300px;height:300px;max-width:100%;margin:0 auto;">
                <p style="margin:10px 0 0;font-size:13px;line-height:1.5;color:#475569;">
                    Vui lòng lưu hoặc chụp màn hình mã QR này. Khi đến sân, nhân viên sẽ quét mã để check-in cho đơn đặt sân.
                </p>
                <?php if (!empty($qrPayload)): ?>
                <div style="margin-top:8px;font-size:11px;color:#94a3b8;word-break:break-all;">
                    <?php echo e($qrPayload); ?>
                </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>

        <div style="background:#f8fafc;border-radius:0 0 12px 12px;padding:18px 28px;font-size:12px;color:#6b7280;text-align:center;">
            Email tự động từ <?php echo e($siteName); ?>.
            <?php if ($hotline !== ''): ?>Mọi thắc mắc vui lòng liên hệ <?php echo e($hotline); ?>.<?php endif; ?>
        </div>
    </div>
</body>
</html>
