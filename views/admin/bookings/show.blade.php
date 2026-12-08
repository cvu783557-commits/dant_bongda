@extends('layouts.admin')
@section('title', 'Chi tiết lịch ' . bookingCode($booking['id']))
@section('content')

<?php
$id = (int)$booking['id'];
$stt = $booking['status'];
$bookingServicesTotal = array_sum(array_map(
    static fn ($item) => (float)$item['subtotal'],
    $bookingServices ?? []
));
$pitchTotal = max(0, (float)$booking['total_price'] - $bookingServicesTotal);
?>

<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h3 class="fw-bold mb-1">Chi tiết lịch <?php echo bookingCode($id); ?>
            <span class="fs-6 ms-2"><?php echo bookingStatusBadge($stt); ?> <?php echo paymentStatusBadge($booking['payment_status']); ?></span>
        </h3>
        <div class="text-muted small">Tạo lúc <?php echo formatDateTime($booking['created_at']); ?>
            <?php if (!empty($booking['updated_at'])): ?>
                • Cập nhật lúc <?php echo formatDateTime($booking['updated_at']); ?>
            <?php endif; ?>
            <?php if (!empty($booking['creator_name'])): ?>
                • Người tạo: <strong><?php echo e($booking['creator_name']); ?></strong>
            <?php endif; ?>
        </div>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <a href="<?php echo route('admin/bookings'); ?>" class="btn btn-outline-secondary">← Danh sách</a>
        <a href="<?php echo route('admin/bookings/calendar') . '?date=' . $booking['booking_date']; ?>" class="btn btn-outline-success">📅 Xem lịch</a>
        <a href="<?php echo route('admin/bookings/' . $id . '/invoice'); ?>" class="btn btn-outline-primary">🧾 Hóa đơn / In</a>
        <?php if (!empty($canEdit) && $stt !== 'cancelled'): ?>
            <a href="<?php echo route('admin/bookings/' . $id . '/edit'); ?>" class="btn btn-primary">✏️ Sửa lịch</a>
        <?php endif; ?>
    </div>
</div>

<?php if ($success): ?><div class="alert alert-success" role="alert"><?php echo $success; ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-danger" role="alert"><?php echo $error; ?></div><?php endif; ?>
<?php if (!empty($booking['series_id'])): ?>
    <div class="alert alert-info" role="alert">
        <?php if (($series['recurrence_type'] ?? 'daily_30') === 'weekdays'): ?>
            Lịch đặt theo các ngày <?php echo e(implode(', ', $seriesWeekdayLabels)); ?> hàng tuần
            trong tháng #<?php echo (int)$booking['series_id']; ?>.
            <?php foreach ($seriesWeekdayTimeSlots as $timeLabel): ?>
                <div><?php echo e($timeLabel); ?></div>
            <?php endforeach; ?>
        <?php else: ?>
            Lịch đặt theo tháng #<?php echo (int)$booking['series_id']; ?> — khung giờ này được giữ liên tục 30 ngày.
        <?php endif; ?>
    </div>
<?php endif; ?>

<!-- HÀNH ĐỘNG NHANH -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body p-3 d-flex gap-2 flex-wrap">
        <div class="d-flex gap-2 flex-wrap">
            <?php if (!empty($canConfirm) && $stt === 'pending'): ?>
                <form method="post" action="<?php echo route('admin/bookings/' . $id . '/confirm'); ?>" class="d-inline">
                    <button class="btn btn-success" type="submit">✅ Xác nhận lịch</button>
                </form>
            <?php endif; ?>
            <?php if (!empty($canConfirm) && $stt === 'confirmed'): ?>
                <a href="<?php echo route('admin/check-in/' . $id); ?>" class="btn btn-info text-white">
                    ✅ Đối chiếu / Check-in
                </a>
            <?php endif; ?>
            <?php if (!empty($canConfirm) && $stt === 'in_progress'): ?>
                <?php if ($remaining <= 0.001): ?>
                    <form method="post" action="<?php echo route('admin/bookings/' . $id . '/complete'); ?>" class="d-inline"
                          onsubmit="return confirm('Xác nhận đơn đã thanh toán đầy đủ và hoàn thành?');">
                        <button class="btn btn-success" type="submit">🏁 Hoàn thành</button>
                    </form>
                <?php else: ?>
                    <button class="btn btn-success" type="button" disabled
                            title="Cần ghi nhận thanh toán đủ số tiền">
                        🏁 Hoàn thành
                    </button>
                    <small class="text-danger align-self-center">
                        Cần ghi nhận thanh toán đủ <?php echo formatMoney($remaining); ?> trước khi hoàn thành.
                    </small>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- CỘT TRÁI -->
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-transparent"><h5 class="fw-bold mb-0">👥 Thông tin khách hàng</h5></div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-sm-4 text-muted">Họ và tên</div>
                    <div class="col-sm-8 fw-semibold"><?php echo e($booking['customer_name']); ?></div>
                    <div class="col-sm-4 text-muted">Số điện thoại</div>
                    <div class="col-sm-8 fw-semibold">
                        📞 <a href="tel:<?php echo e($booking['customer_phone']); ?>"><?php echo e($booking['customer_phone']); ?></a>
                    </div>
                    <?php if (!empty($booking['customer_email'])): ?>
                        <div class="col-sm-4 text-muted">Email</div>
                        <div class="col-sm-8 fw-semibold">✉️ <a href="mailto:<?php echo e($booking['customer_email']); ?>"><?php echo e($booking['customer_email']); ?></a></div>
                    <?php endif; ?>
                    <?php if (!empty($customer)): ?>
                        <div class="col-sm-4 text-muted">Lịch sử đơn hàng</div>
                        <div class="col-sm-8">
                            <span class="badge bg-secondary">Tổng <?php echo (int)((is_countable($history)?count($history):0) + 1); ?> đơn</span>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-transparent"><h5 class="fw-bold mb-0">🏟️ Thông tin sân & đặt lịch</h5></div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-sm-4 text-muted">Sân</div>
                    <div class="col-sm-8 fw-semibold">
                        <?php echo e($booking['pitch_name']); ?>
                        <span class="badge bg-success-subtle text-success ms-1">Sân <?php echo (int)($booking['court_number'] ?? 1); ?></span>
                        <span class="badge bg-secondary ms-1">Sân <?php echo (int)$booking['pitch_type']; ?> người</span>
                    </div>
                    <div class="col-sm-4 text-muted">Ngày đặt</div>
                    <div class="col-sm-8 fw-semibold"><?php echo formatDate($booking['booking_date']); ?></div>
                    <div class="col-sm-4 text-muted">Giờ</div>
                    <div class="col-sm-8 fw-semibold">
                        <?php echo formatTime($booking['start_time']) . ' → ' . formatTime($booking['end_time']); ?>
                        <span class="badge bg-info text-dark ms-1"><?php echo $hours; ?> giờ</span>
                    </div>
                    <div class="col-sm-4 text-muted">Ghi chú</div>
                    <div class="col-sm-8">
                        <?php if (!empty($booking['note'])): ?>
                            <div class="p-2 bg-light rounded border"><?php echo nl2br(e($booking['note'])); ?></div>
                        <?php else: ?>
                            <span class="text-muted">(không có)</span>
                        <?php endif; ?>
                    </div>
                    <?php if (!empty($booking['cancellation_reason'])): ?>
                        <div class="col-sm-4 text-muted">Lý do hủy</div>
                        <div class="col-sm-8 text-danger fw-semibold">
                            🚫 <?php echo nl2br(e($booking['cancellation_reason'])); ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <?php if (!empty($bookingServices)): ?>
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-transparent">
                    <h5 class="fw-bold mb-0">🧾 Dịch vụ đã chọn</h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Dịch vụ</th>
                                    <th class="text-end">Đơn giá</th>
                                    <th class="text-center">Số lượng</th>
                                    <th class="text-end">Thành tiền</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($bookingServices as $item): ?>
                                    <tr>
                                        <td>
                                            <div class="fw-semibold"><?php echo e($item['service_name'] ?? 'Dịch vụ'); ?></div>
                                            <small class="text-muted"><?php echo e($item['service_category'] ?? ''); ?></small>
                                        </td>
                                        <td class="text-end"><?php echo formatMoney($item['unit_price']); ?> / <?php echo e($item['service_unit'] ?? ''); ?></td>
                                        <td class="text-center"><?php echo (int)$item['quantity']; ?></td>
                                        <td class="text-end fw-semibold"><?php echo formatMoney($item['subtotal']); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <?php if (!empty($history)): ?>
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-transparent"><h5 class="fw-bold mb-0">📜 Lịch sử đặt sân của KH này</h5></div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr><th>Mã</th><th>Sân</th><th>Ngày</th><th>Giờ</th><th>Tiền</th><th>TT</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach (array_slice($history, 0, 10) as $h): ?>
                                <tr style="cursor:pointer;" onclick="location.href='<?php echo route('admin/bookings/' . $h['id']); ?>'">
                                    <td class="fw-semibold"><?php echo bookingCode($h['id']); ?></td>
                                    <td><?php echo e($h['pitch_name'] ?? ''); ?></td>
                                    <td><?php echo formatDate($h['booking_date']); ?></td>
                                    <td><?php echo formatTime($h['start_time']).'-'.formatTime($h['end_time']); ?></td>
                                    <td class="fw-semibold text-success"><?php echo formatMoney($h['total_price']); ?></td>
                                    <td><?php echo bookingStatusBadge($h['status']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- CỘT PHẢI -->
    <div class="col-lg-5">
        <?php if ($stt !== 'cancelled'): ?>
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-transparent">
                <h5 class="fw-bold mb-0">➕ Thêm dịch vụ vào đơn</h5>
            </div>
            <div class="card-body">
                <form method="post" action="<?php echo route('admin/bookings/' . $id . '/services'); ?>">
                    <input type="hidden" name="_csrf_token" value="<?php echo e(csrfToken()); ?>">
                    <input type="hidden" name="return_to" value="detail">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Dịch vụ</label>
                        <select name="service_id" class="form-select" required <?php echo empty($availableServices) ? 'disabled' : ''; ?>>
                            <option value="">Chọn dịch vụ</option>
                            <?php foreach ($availableServices as $service): ?>
                                <option value="<?php echo (int)$service['id']; ?>">
                                    <?php echo e($service['name']); ?> · <?php echo formatMoney($service['price']); ?> / <?php echo e($service['unit']); ?> (còn <?php echo (int)$service['stock']; ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Số lượng</label>
                        <input type="number" name="quantity" class="form-control"
                               value="1" min="1" max="20" required
                               <?php echo empty($availableServices) ? 'disabled' : ''; ?>>
                    </div>
                    <button type="submit" class="btn btn-success w-100"
                            <?php echo empty($availableServices) ? 'disabled' : ''; ?>>
                        Thêm vào hóa đơn
                    </button>
                    <?php if (empty($availableServices)): ?>
                        <div class="text-muted small mt-2">Không có dịch vụ còn hàng.</div>
                    <?php endif; ?>
                </form>
            </div>
        </div>
        <?php endif; ?>

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-transparent">
                <h5 class="fw-bold mb-0">💰 Thanh toán
                    <?php if (!empty($seriesSummary)): ?>
                    <span class="badge bg-primary ms-1">Gói <?php echo (int)$seriesSummary['count']; ?> ngày</span>
                    <?php endif; ?>
                </h5>
            </div>
            <div class="card-body">
                <?php
                $displayTotal = $seriesSummary ? $seriesSummary['total_price'] : (float)$booking['total_price'];
                $displayDeposit = $seriesSummary ? $seriesSummary['deposit'] : (float)$booking['deposit'];
                $displayPaid = $seriesSummary ? $seriesSummary['paid_amount'] : (float)$booking['paid_amount'];
                $displayRemaining = $seriesSummary ? max(0, $displayTotal - $displayPaid) : $remaining;
                ?>
                <div class="d-flex justify-content-between py-2 border-bottom">
                    <span class="text-muted">Giá sân (<?php echo $hours; ?> giờ × <?php echo formatMoney($booking['price_per_hour'] ?? 0); ?>/giờ)</span>
                    <span class="fw-semibold"><?php echo formatMoney($pitchTotal); ?></span>
                </div>
                <?php if ($bookingServicesTotal > 0): ?>
                    <?php foreach ($bookingServices as $item): ?>
                        <div class="d-flex justify-content-between py-2 border-bottom">
                            <span class="text-muted">
                                <?php echo e($item['service_name'] ?? 'Dịch vụ'); ?>
                                <?php if ((int)$item['quantity'] > 1): ?>
                                    ×<?php echo (int)$item['quantity']; ?>
                                <?php endif; ?>
                            </span>
                            <span class="fw-semibold"><?php echo formatMoney($item['subtotal']); ?></span>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
                <div class="d-flex justify-content-between py-2 border-bottom">
                    <span class="fw-semibold">Tổng tiền<?php echo $seriesSummary ? ' (cả gói)' : ''; ?></span>
                    <span class="fw-bold text-success"><?php echo formatMoney($displayTotal); ?></span>
                </div>
                <div class="d-flex justify-content-between py-2 border-bottom">
                    <span class="text-muted">Tiền đặt cọc (30%)</span>
                    <span class="fw-semibold"><?php echo formatMoney($displayDeposit); ?></span>
                </div>
                <div class="d-flex justify-content-between py-2 border-bottom">
                    <span class="text-muted">Đã thanh toán</span>
                    <span class="fw-semibold text-success"><?php echo formatMoney($displayPaid); ?></span>
                </div>
                <div class="d-flex justify-content-between py-2 border-bottom">
                    <span class="text-muted">Còn lại</span>
                    <span class="fw-bold fs-5 <?php echo $displayRemaining > 0 ? 'text-danger' : 'text-success'; ?>">
                        <?php echo formatMoney($displayRemaining); ?>
                    </span>
                </div>
                <div class="d-flex justify-content-between py-2 border-bottom">
                    <span class="text-muted">Phương thức</span>
                    <span class="fw-semibold"><?php echo e($payMethods[$booking['payment_method']] ?? $booking['payment_method']); ?></span>
                </div>
                <div class="d-flex justify-content-between py-2">
                    <span class="text-muted">Trạng thái TT</span>
                    <span><?php echo paymentStatusBadge($booking['payment_status']); ?></span>
                </div>
            </div>
        </div>

        <?php if (!empty($canPay) && $stt !== 'cancelled' && $displayRemaining > 0.001): ?>
        <div class="card border-0 shadow-sm mb-4 border-success border-opacity-25">
            <div class="card-header bg-success bg-opacity-10 border-bottom border-success border-opacity-25">
                <h5 class="fw-bold mb-0">
                    💳 Thanh toán nốt tại sân
                    <?php if (!empty($seriesSummary)): ?>
                    <span class="badge bg-primary ms-1">Toàn gói</span>
                    <?php endif; ?>
                </h5>
            </div>
            <div class="card-body">
                <?php
                $remainingInt = (int)ceil($displayRemaining);
                $depositStatus = \App\Models\Booking::PAY_DEPOSIT;
                $isDepositOnly = ($seriesSummary
                        ? $seriesSummary['paid_amount'] + 0.001 >= $seriesSummary['deposit']
                          && $seriesSummary['paid_amount'] - 0.001 <= $seriesSummary['deposit']
                          && $booking['payment_status'] === $depositStatus
                        : $booking['payment_status'] === $depositStatus
                          && (float)$booking['paid_amount'] + 0.001 >= (float)$booking['deposit']
                          && (float)$booking['paid_amount'] - 0.001 <= (float)$booking['deposit']);
                $isSeries = !empty($seriesSummary);
                ?>
                <?php if ($isDepositOnly): ?>
                    <div class="alert alert-info py-2 small mb-3">
                        Khách đã đặt cọc <?php echo formatMoney($displayDeposit); ?> (<?php echo e($payMethods[$booking['payment_method']] ?? $booking['payment_method']); ?>).
                        Khách đến sân thanh toán nốt <strong><?php echo formatMoney($displayRemaining); ?></strong>
                        <?php echo $isSeries ? ' cho toàn bộ gói ' . (int)$seriesSummary['count'] . ' ngày.' : '.'; ?>
                    </div>
                <?php endif; ?>
                <form id="bookingPaymentForm" method="post" action="<?php echo route('admin/bookings/' . $id . '/payment'); ?>" novalidate>
                    <input type="hidden" name="_csrf_token" value="<?php echo e(csrfToken()); ?>">
                    <?php if ($isSeries): ?>
                        <input type="hidden" name="pay_for_series" value="1">
                    <?php endif; ?>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Số tiền (VNĐ)</label>
                        <div class="input-group">
                            <input type="text" name="payment_amount" id="payment_amount" required
                                   inputmode="numeric" pattern="[0-9]+"
                                   class="form-control"
                                   data-remaining="<?php echo $remainingInt; ?>"
                                   value="<?php echo $remainingInt; ?>"
                                   placeholder="Số tiền khách trả thêm">
                            <span class="input-group-text">VNĐ</span>
                        </div>
                        <div class="form-text">Số tiền tối đa có thể nhập: <strong class="text-danger"><?php echo formatMoney($displayRemaining); ?></strong></div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Phương thức</label>
                        <select name="payment_method" id="payment_method" class="form-select">
                            <?php foreach ($payMethods as $k => $v): ?>
                                <option value="<?php echo $k; ?>" <?php echo $k === 'cash' ? 'selected' : ''; ?>>
                                    <?php echo e($v); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="d-flex gap-2 flex-wrap">
                        <button type="button" id="payRemainingAtVenueBtn" class="btn btn-success w-100"
                                data-amount="<?php echo $remainingInt; ?>">
                            💰 Thanh toán nốt <?php echo formatMoney($displayRemaining); ?> (Tiền mặt)
                        </button>
                        <button type="submit" class="btn btn-outline-success w-100">💾 Ghi nhận thanh toán</button>
                    </div>
                </form>
            </div>
        </div>
        <?php endif; ?>

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-transparent">
                <h5 class="fw-bold mb-0">📜 Lịch sử giao dịch</h5>
            </div>
            <div class="card-body p-0">
                <?php if (empty($paymentTransactions)): ?>
                    <p class="text-muted p-3 mb-0">Chưa có giao dịch được ghi nhận.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-sm table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Thời gian</th>
                                    <th>Loại</th>
                                    <th>Phương thức</th>
                                    <th class="text-end">Số tiền</th>
                                    <th>Ghi chú / Người ghi nhận</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($paymentTransactions as $transaction): ?>
                                    <?php
                                    $transactionStatusLabels = [
                                        'success' => ['Đã thu', 'text-success'],
                                        'failed' => ['Thất bại', 'text-danger'],
                                        'refund' => ['Hoàn tiền', 'text-primary'],
                                    ];
                                    [$transactionLabel, $transactionClass] =
                                        $transactionStatusLabels[$transaction['status']] ?? ['Không rõ', 'text-muted'];
                                    ?>
                                    <tr>
                                        <td class="text-nowrap"><?php echo formatDateTime($transaction['created_at']); ?></td>
                                        <td class="fw-semibold <?php echo $transactionClass; ?>"><?php echo $transactionLabel; ?></td>
                                        <td><?php echo e($payMethods[$transaction['payment_method']] ?? $transaction['payment_method']); ?></td>
                                        <td class="text-end text-nowrap"><?php echo formatMoney($transaction['amount']); ?></td>
                                        <td>
                                            <?php echo e($transaction['note'] ?? ''); ?>
                                            <?php if (!empty($transaction['recorder_name'])): ?>
                                                <span class="text-muted small"> · <?php echo e($transaction['recorder_name']); ?></span>
                                            <?php endif; ?>
                                            <?php if (!empty($transaction['reference_code'])): ?>
                                                <div class="text-muted small">Mã: <?php echo e($transaction['reference_code']); ?></div>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-header bg-transparent"><h5 class="fw-bold mb-0">📋 Quy trình trạng thái</h5></div>
            <div class="card-body">
                <div class="d-flex align-items-center gap-2 flex-wrap mb-2">
                    <span class="badge border bg-warning-subtle text-warning-emphasis border-warning-subtle">Chờ xác nhận</span>
                    <span>→</span>
                    <span class="badge border bg-primary-subtle text-primary border-primary-subtle">Đã xác nhận</span>
                    <span>→</span>
                    <span class="badge border bg-info-subtle text-info-emphasis border-info-subtle">Đang sử dụng</span>
                    <span>→</span>
                    <span class="badge border bg-success-subtle text-success border-success-subtle">Hoàn thành</span>
                </div>
                <div class="small text-muted mb-2">
                    Hoặc: <span class="badge border bg-warning-subtle text-warning-emphasis border-warning-subtle">Chờ xác nhận</span>
                    / <span class="badge border bg-primary-subtle text-primary border-primary-subtle">Đã xác nhận</span>
                    → <span class="badge border bg-danger-subtle text-danger border-danger-subtle">Đã hủy</span>
                </div>
                <div class="small text-muted">Trạng thái hiện tại:</div>
                <div><?php echo bookingStatusBadge($stt); ?></div>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    var form = document.getElementById('bookingPaymentForm');
    var amountInput = document.getElementById('payment_amount');
    var methodSelect = document.getElementById('payment_method');
    var quickBtn = document.getElementById('payRemainingAtVenueBtn');
    if (!form || !amountInput) return;

    function validateAmount() {
        var raw = amountInput.value.replace(/[^\d]/g, '');
        var amount = parseInt(raw || '0', 10);
        var remaining = parseInt(amountInput.getAttribute('data-remaining') || '0', 10);
        if (!amount || amount < 1) {
            amountInput.setCustomValidity('Vui lòng nhập số tiền hợp lệ');
            amountInput.reportValidity();
            return false;
        }
        if (amount > remaining) {
            amountInput.setCustomValidity('Số tiền không được vượt quá số còn phải trả');
            amountInput.reportValidity();
            return false;
        }
        amountInput.setCustomValidity('');
        amountInput.value = String(amount);
        return true;
    }

    form.addEventListener('submit', function (event) {
        if (!validateAmount()) {
            event.preventDefault();
            return;
        }
        if (!window.confirm('Đã thu đủ dịch vụ chưa?')) {
            event.preventDefault();
        }
    });
    amountInput.addEventListener('input', function () {
        amountInput.setCustomValidity('');
    });

    // Nút nhanh: thanh toán nốt toàn bộ số còn lại bằng tiền mặt tại sân.
    if (quickBtn && methodSelect) {
        quickBtn.addEventListener('click', function () {
            var remaining = parseInt(amountInput.getAttribute('data-remaining') || '0', 10);
            amountInput.value = String(remaining);
            methodSelect.value = 'cash';
            if (validateAmount() && window.confirm('Đã thu đủ dịch vụ chưa?')) {
                form.submit();
            }
        });
    }
})();
</script>

@endsection
