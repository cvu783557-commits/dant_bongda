<?php
$paymentMethods = \App\Models\Booking::getPaymentMethods();
$paymentStatuses = \App\Models\Booking::getPaymentStatuses();
$methodLabel = $paymentMethods[$booking['payment_method'] ?? ''] ?? ($booking['payment_method'] ?? '');
$statusLabel = $paymentStatuses[$booking['payment_status'] ?? ''] ?? ($booking['payment_status'] ?? '');
$remaining = max(0, (float)$booking['total_price'] - (float)$booking['paid_amount']);
$pitchType = isset($booking['pitch_type']) && $booking['pitch_type'] !== null
    ? (int)$booking['pitch_type']
    : null;
$pitchTypeLabel = $pitchType !== null ? 'Sân ' . $pitchType . ' người' : '';
$pitchAddress = trim((string)($booking['pitch_address'] ?? ''));
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Xác nhận thanh toán</title>
</head>
<body style="margin:0;padding:0;background:#f1f5f9;font-family:'Segoe UI',Tahoma,Arial,sans-serif;color:#1f2937;">
    <div style="max-width:640px;margin:0 auto;padding:24px;">
        <div style="background:#16a34a;color:#ffffff;border-radius:12px 12px 0 0;padding:24px 28px;">
            <div style="font-size:13px;letter-spacing:1px;text-transform:uppercase;opacity:.85;"><?php echo e($siteName); ?></div>
            <div style="font-size:22px;font-weight:700;margin-top:6px;">Đặt sân thành công</div>
            <div style="font-size:14px;margin-top:6px;opacity:.9;">Xác nhận đặt cọc và thông tin đặt sân của bạn</div>
        </div>

        <div style="background:#ffffff;padding:28px;">
            <p style="margin:0 0 16px;font-size:15px;">
                Xin chào <strong><?php echo e($booking['customer_name'] ?? 'Quý khách'); ?></strong>,
            </p>
            <p style="margin:0 0 20px;font-size:14px;line-height:1.6;">
                Chúng tôi đã nhận được tiền đặt cọc cho đơn đặt sân
                <strong><?php echo e(bookingCode((int)$booking['id'])); ?></strong>.
                Dưới đây là thông tin xác nhận đặt sân và thanh toán của bạn.
            </p>

            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;font-size:14px;">
                <tr>
                    <td style="padding:10px 0;border-bottom:1px solid #e5e7eb;color:#6b7280;">Mã đơn đặt sân</td>
                    <td style="padding:10px 0;border-bottom:1px solid #e5e7eb;text-align:right;font-weight:600;"><?php echo e(bookingCode((int)$booking['id'])); ?></td>
                </tr>
                <tr>
                    <td style="padding:10px 0;border-bottom:1px solid #e5e7eb;color:#6b7280;">Thời điểm thanh toán</td>
                    <td style="padding:10px 0;border-bottom:1px solid #e5e7eb;text-align:right;"><?php echo e($paidAt); ?></td>
                </tr>
                <tr>
                    <td style="padding:10px 0;border-bottom:1px solid #e5e7eb;color:#6b7280;">Phương thức thanh toán</td>
                    <td style="padding:10px 0;border-bottom:1px solid #e5e7eb;text-align:right;"><?php echo e($methodLabel); ?></td>
                </tr>
                <?php if (!empty($transactionNo)): ?>
                <tr>
                    <td style="padding:10px 0;border-bottom:1px solid #e5e7eb;color:#6b7280;">Mã giao dịch</td>
                    <td style="padding:10px 0;border-bottom:1px solid #e5e7eb;text-align:right;"><?php echo e($transactionNo); ?></td>
                </tr>
                <?php endif; ?>
                <tr>
                    <td style="padding:10px 0;border-bottom:1px solid #e5e7eb;color:#6b7280;">Trạng thái thanh toán</td>
                    <td style="padding:10px 0;border-bottom:1px solid #e5e7eb;text-align:right;font-weight:600;color:#16a34a;"><?php echo e($statusLabel); ?></td>
                </tr>
            </table>

            <h3 style="font-size:15px;margin:24px 0 12px;">Thông tin đặt sân</h3>
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;font-size:14px;">
                <tr>
                    <td style="padding:10px 0;border-bottom:1px solid #e5e7eb;color:#6b7280;">Sân</td>
                    <td style="padding:10px 0;border-bottom:1px solid #e5e7eb;text-align:right;"><?php echo e($booking['pitch_name'] ?? ''); ?></td>
                </tr>
                <?php if ($pitchTypeLabel !== ''): ?>
                <tr>
                    <td style="padding:10px 0;border-bottom:1px solid #e5e7eb;color:#6b7280;">Loại sân</td>
                    <td style="padding:10px 0;border-bottom:1px solid #e5e7eb;text-align:right;"><?php echo e($pitchTypeLabel); ?></td>
                </tr>
                <?php endif; ?>
                <?php if ($pitchAddress !== ''): ?>
                <tr>
                    <td style="padding:10px 0;border-bottom:1px solid #e5e7eb;color:#6b7280;">Địa chỉ sân</td>
                    <td style="padding:10px 0;border-bottom:1px solid #e5e7eb;text-align:right;"><?php echo e($pitchAddress); ?></td>
                </tr>
                <?php endif; ?>
                <?php if (!empty($booking['court_number'])): ?>
                <tr>
                    <td style="padding:10px 0;border-bottom:1px solid #e5e7eb;color:#6b7280;">Số sân</td>
                    <td style="padding:10px 0;border-bottom:1px solid #e5e7eb;text-align:right;"><?php echo e($booking['court_number']); ?></td>
                </tr>
                <?php endif; ?>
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
                <tr>
                    <td style="padding:10px 0;border-bottom:1px solid #e5e7eb;color:#6b7280;">Khách hàng</td>
                    <td style="padding:10px 0;border-bottom:1px solid #e5e7eb;text-align:right;">
                        <?php echo e($booking['customer_name'] ?? ''); ?>
                        <?php if (!empty($booking['customer_phone'])): ?> - <?php echo e($booking['customer_phone']); ?><?php endif; ?>
                    </td>
                </tr>
                <?php if ($series && $seriesRange): ?>
                <tr>
                    <td style="padding:10px 0;border-bottom:1px solid #e5e7eb;color:#6b7280;">Gói đặt cố định</td>
                    <td style="padding:10px 0;border-bottom:1px solid #e5e7eb;text-align:right;">
                        <?php echo e(formatDate($seriesRange['start_date'])); ?> - <?php echo e(formatDate($seriesRange['end_date'])); ?>
                        (<?php echo (int)$seriesRange['total']; ?> buổi)
                    </td>
                </tr>
                <?php endif; ?>
            </table>

            <?php if (!empty($services)): ?>
            <h3 style="font-size:15px;margin:24px 0 12px;">Dịch vụ đi kèm</h3>
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;font-size:14px;">
                <tr style="background:#f8fafc;">
                    <th align="left" style="padding:8px;border-bottom:1px solid #e5e7eb;">Dịch vụ</th>
                    <th align="center" style="padding:8px;border-bottom:1px solid #e5e7eb;">SL</th>
                    <th align="right" style="padding:8px;border-bottom:1px solid #e5e7eb;">Thành tiền</th>
                </tr>
                <?php foreach ($services as $service): ?>
                <tr>
                    <td style="padding:8px;border-bottom:1px solid #e5e7eb;"><?php echo e($service['service_name'] ?? ''); ?></td>
                    <td align="center" style="padding:8px;border-bottom:1px solid #e5e7eb;"><?php echo (int)($service['quantity'] ?? 0); ?></td>
                    <td align="right" style="padding:8px;border-bottom:1px solid #e5e7eb;"><?php echo e(formatMoney($service['subtotal'] ?? 0)); ?></td>
                </tr>
                <?php endforeach; ?>
            </table>
            <?php endif; ?>

            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;font-size:14px;margin-top:20px;">
                <tr>
                    <td style="padding:8px 0;color:#6b7280;">Tổng tiền đơn</td>
                    <td style="padding:8px 0;text-align:right;"><?php echo e(formatMoney($booking['total_price'] ?? 0)); ?></td>
                </tr>
                <tr>
                    <td style="padding:8px 0;color:#6b7280;">Tiền đặt cọc</td>
                    <td style="padding:8px 0;text-align:right;"><?php echo e(formatMoney($booking['deposit'] ?? 0)); ?></td>
                </tr>
                <tr>
                    <td style="padding:8px 0;color:#6b7280;">Đã thanh toán</td>
                    <td style="padding:8px 0;text-align:right;font-weight:700;color:#16a34a;"><?php echo e(formatMoney($booking['paid_amount'] ?? 0)); ?></td>
                </tr>
                <?php if ($remaining > 0): ?>
                <tr>
                    <td style="padding:8px 0;color:#6b7280;">Còn lại</td>
                    <td style="padding:8px 0;text-align:right;font-weight:600;color:#dc2626;"><?php echo e(formatMoney($remaining)); ?></td>
                </tr>
                <?php endif; ?>
            </table>

            <?php if (!empty($booking['note'])): ?>
            <p style="margin:20px 0 0;font-size:13px;color:#6b7280;">Ghi chú: <?php echo e($booking['note']); ?></p>
            <?php endif; ?>

            <div style="margin-top:24px;padding:16px 18px;background:#f0fdf4;border:1px solid #bbf7d0;border-radius:10px;font-size:14px;">
                <div style="font-weight:700;color:#166534;margin-bottom:8px;">Thông tin liên hệ sân bóng</div>
                <div style="line-height:1.7;color:#1f2937;">
                    <div><strong><?php echo e($booking['pitch_name'] ?? $siteName); ?></strong></div>
                    <?php if ($pitchAddress !== ''): ?>
                    <div>Địa chỉ: <?php echo e($pitchAddress); ?></div>
                    <?php endif; ?>
                    <?php if ($hotline !== ''): ?>
                    <div>Hotline: <a href="tel:<?php echo e($hotline); ?>" style="color:#166534;text-decoration:none;font-weight:600;"><?php echo e($hotline); ?></a></div>
                    <?php endif; ?>
                    <div>Vui lòng đến trước giờ bắt đầu 10 phút và mang theo mã đơn <?php echo e(bookingCode((int)$booking['id'])); ?>.</div>
                </div>
            </div>
        </div>

        <div style="background:#f8fafc;border-radius:0 0 12px 12px;padding:18px 28px;font-size:12px;color:#6b7280;text-align:center;">
            Email tự động từ <?php echo e($siteName); ?>.
            <?php if ($hotline !== ''): ?>Mọi thắc mắc vui lòng liên hệ <?php echo e($hotline); ?>.<?php endif; ?>
        </div>
    </div>
</body>
</html>
