<?php
$paymentMethods = \App\Models\Booking::getPaymentMethods();
$paymentStatuses = \App\Models\Booking::getPaymentStatuses();
$methodLabel = $paymentMethods[$booking['payment_method'] ?? ''] ?? ($booking['payment_method'] ?? '');
$statusLabel = $paymentStatuses[$booking['payment_status'] ?? ''] ?? ($booking['payment_status'] ?? '');
$remaining = max(0, (float)$booking['total_price'] - (float)$booking['paid_amount']);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Thông báo đơn đặt sân mới</title>
</head>
<body style="margin:0;padding:0;background:#f1f5f9;font-family:'Segoe UI',Tahoma,Arial,sans-serif;color:#1f2937;">
    <div style="max-width:640px;margin:0 auto;padding:24px;">
        <div style="background:#2563eb;color:#ffffff;border-radius:12px 12px 0 0;padding:24px 28px;">
            <div style="font-size:13px;letter-spacing:1px;text-transform:uppercase;opacity:.85;"><?php echo e($siteName); ?></div>
            <div style="font-size:22px;font-weight:700;margin-top:6px;">
                <?php echo $isCustomerNotification
                    ? (($booking['status'] ?? '') === \App\Models\Booking::STATUS_PENDING ? 'Đã tiếp nhận yêu cầu đặt sân' : 'Thông tin đơn đặt sân')
                    : 'Đơn đặt sân mới'; ?>
            </div>
            <div style="font-size:14px;margin-top:6px;opacity:.9;">
                <?php echo $isCustomerNotification ? 'Thông tin yêu cầu đặt sân của bạn' : 'Khách hàng vừa tạo đơn đặt sân'; ?>
            </div>
        </div>

        <div style="background:#ffffff;padding:28px;">
            <p style="margin:0 0 16px;font-size:15px;">
                Xin chào <strong><?php echo $isCustomerNotification ? e($booking['customer_name'] ?? 'Quý khách') : 'Quản trị viên'; ?></strong>,
            </p>
            <p style="margin:0 0 20px;font-size:14px;line-height:1.6;">
                <?php if ($isCustomerNotification): ?>
                    <?php if (($booking['status'] ?? '') === \App\Models\Booking::STATUS_PENDING): ?>
                        Chúng tôi đã nhận được yêu cầu đặt sân của bạn lúc
                        <strong><?php echo e($createdAt); ?></strong>. Quản lý sẽ xác nhận đơn trong thời gian sớm nhất.
                    <?php else: ?>
                        Đơn đặt sân của bạn đã được ghi nhận với trạng thái
                        <strong><?php echo e($bookingStatusLabel); ?></strong>.
                    <?php endif; ?>
                <?php else: ?>
                    Có một đơn đặt sân mới được tạo lúc
                    <strong><?php echo e($createdAt); ?></strong>. Dưới đây là thông tin chi tiết đơn đặt sân.
                <?php endif; ?>
            </p>

            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;font-size:14px;">
                <tr>
                    <td style="padding:10px 0;border-bottom:1px solid #e5e7eb;color:#6b7280;">Mã đơn đặt sân</td>
                    <td style="padding:10px 0;border-bottom:1px solid #e5e7eb;text-align:right;font-weight:600;"><?php echo e(bookingCode((int)$booking['id'])); ?></td>
                </tr>
                <tr>
                    <td style="padding:10px 0;border-bottom:1px solid #e5e7eb;color:#6b7280;">Thời gian tạo đơn</td>
                    <td style="padding:10px 0;border-bottom:1px solid #e5e7eb;text-align:right;"><?php echo e($createdAt); ?></td>
                </tr>
                <tr>
                    <td style="padding:10px 0;border-bottom:1px solid #e5e7eb;color:#6b7280;">Phương thức thanh toán</td>
                    <td style="padding:10px 0;border-bottom:1px solid #e5e7eb;text-align:right;"><?php echo e($methodLabel); ?></td>
                </tr>
                <tr>
                    <td style="padding:10px 0;border-bottom:1px solid #e5e7eb;color:#6b7280;">Trạng thái thanh toán</td>
                    <td style="padding:10px 0;border-bottom:1px solid #e5e7eb;text-align:right;font-weight:600;color:#d97706;"><?php echo e($statusLabel); ?></td>
                </tr>
            </table>

            <h3 style="font-size:15px;margin:24px 0 12px;">Thông tin đặt sân</h3>
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;font-size:14px;">
                <tr>
                    <td style="padding:10px 0;border-bottom:1px solid #e5e7eb;color:#6b7280;">Sân</td>
                    <td style="padding:10px 0;border-bottom:1px solid #e5e7eb;text-align:right;"><?php echo e($booking['pitch_name'] ?? ''); ?></td>
                </tr>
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
                <?php if (!empty($booking['customer_email'])): ?>
                <tr>
                    <td style="padding:10px 0;border-bottom:1px solid #e5e7eb;color:#6b7280;">Email khách</td>
                    <td style="padding:10px 0;border-bottom:1px solid #e5e7eb;text-align:right;"><?php echo e($booking['customer_email']); ?></td>
                </tr>
                <?php endif; ?>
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
                    <td style="padding:8px 0;text-align:right;font-weight:700;"><?php echo e(formatMoney($booking['paid_amount'] ?? 0)); ?></td>
                </tr>
                <?php if ($remaining > 0): ?>
                <tr>
                    <td style="padding:8px 0;color:#6b7280;">Cần thanh toán</td>
                    <td style="padding:8px 0;text-align:right;font-weight:600;color:#dc2626;"><?php echo e(formatMoney($remaining)); ?></td>
                </tr>
                <?php endif; ?>
            </table>

            <?php if (!empty($booking['note'])): ?>
            <p style="margin:20px 0 0;font-size:13px;color:#6b7280;">Ghi chú: <?php echo e($booking['note']); ?></p>
            <?php endif; ?>
        </div>

        <div style="background:#f8fafc;border-radius:0 0 12px 12px;padding:18px 28px;font-size:12px;color:#6b7280;text-align:center;">
            Email tự động từ <?php echo e($siteName); ?>.
            <?php if ($hotline !== ''): ?>Mọi thắc mắc vui lòng liên hệ <?php echo e($hotline); ?>.<?php endif; ?>
        </div>
    </div>
</body>
</html>
