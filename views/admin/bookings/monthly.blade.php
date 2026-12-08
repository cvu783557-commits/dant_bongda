@extends('layouts.admin')
@section('title', 'Quản lý đặt sân theo tháng')
@section('content')
<?php
$resetUrl = route('admin/monthly-bookings');
$remaining = static function ($total, $paid) {
    return max(0, (float)$total - (float)$paid);
};
?>

<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h3 class="fw-bold mb-1">Quản lý đặt sân theo tháng</h3>
        <div class="text-muted">Theo dõi các gói đặt sân định kỳ và lịch các buổi trong tháng.</div>
    </div>
    <a href="<?php echo route('admin/bookings'); ?>" class="btn btn-outline-success">📋 Danh sách đặt sân</a>
</div>

<?php if (!empty($success)): ?><div class="alert alert-success" role="alert"><?php echo e($success); ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="alert alert-danger" role="alert"><?php echo e($error); ?></div><?php endif; ?>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <form method="get" action="<?php echo $resetUrl; ?>" class="row g-3 align-items-end">
            <div class="col-sm-6 col-lg-4">
                <label class="form-label">Tìm kiếm</label>
                <input type="search" class="form-control" name="q"
                       value="<?php echo e($filters['q']); ?>"
                       placeholder="Mã gói, tên khách, số điện thoại, tên sân">
            </div>
            <div class="col-sm-6 col-lg-3">
                <label class="form-label">Tháng đặt</label>
                <input type="month" class="form-control" name="month" value="<?php echo e($filters['month']); ?>">
            </div>
            <div class="col-12 d-flex gap-2">
                <button type="submit" class="btn btn-success">🔍 Tìm kiếm / Lọc</button>
                <a class="btn btn-outline-secondary" href="<?php echo $resetUrl; ?>">Đặt lại</a>
            </div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <h5 class="fw-bold mb-0">Danh sách gói đặt sân tháng</h5>
        <span class="text-muted small"><?php echo count($series); ?> gói</span>
    </div>
    <div class="card-body p-0">
        <?php if (empty($series)): ?>
            <div class="alert alert-info m-3 mb-0">Không có gói đặt sân theo tháng phù hợp điều kiện.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Gói đặt</th>
                            <th>Khách hàng</th>
                            <th>Sân</th>
                            <th>Tháng / thời gian</th>
                            <th>Lịch định kỳ</th>
                            <th class="text-end">Tổng tiền</th>
                            <th class="text-end">Đã thanh toán</th>
                            <th>Thanh toán</th>
                            <th class="text-end">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($series as $item): ?>
                            <?php
                            $seriesId = (int)$item['series_id'];
                            $isWeekdays = ($item['recurrence_type'] ?? '') === 'weekdays';
                            $weekdays = \App\Models\Booking::formatWeekdayList($item['recurrence_weekdays'] ?? null);
                            ?>
                            <tr>
                                <td class="text-nowrap">
                                    <div class="fw-semibold">Gói #<?php echo $seriesId; ?></div>
                                    <small class="text-muted"><?php echo (int)$item['occurrence_count']; ?> buổi</small>
                                </td>
                                <td>
                                    <div class="fw-semibold"><?php echo e($item['customer_name'] ?? ''); ?></div>
                                    <small class="text-muted">📞 <?php echo e($item['customer_phone'] ?? ''); ?></small>
                                </td>
                                <td>
                                    <div class="fw-semibold"><?php echo e($item['pitch_name'] ?? ''); ?></div>
                                    <small class="text-muted">
                                        Sân con <?php echo (int)($item['court_number'] ?? 1); ?> ·
                                        <?php echo (int)($item['pitch_type'] ?? 0); ?> người
                                    </small>
                                </td>
                                <td class="text-nowrap">
                                    <div><?php echo date('m/Y', strtotime($item['booking_month'])); ?></div>
                                    <small class="text-muted">
                                        <?php echo formatDate($item['start_date']); ?> → <?php echo formatDate($item['end_date']); ?>
                                    </small>
                                </td>
                                <td>
                                    <?php if ($isWeekdays): ?>
                                        <?php echo e($weekdays ? implode(', ', $weekdays) : 'Theo ngày đã chọn'); ?>
                                    <?php else: ?>
                                        Mỗi ngày
                                        <small class="d-block text-muted">
                                            <?php echo formatTime($item['start_time']); ?> → <?php echo formatTime($item['end_time']); ?>
                                        </small>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end text-nowrap fw-semibold"><?php echo formatMoney($item['total_price']); ?></td>
                                <td class="text-end text-nowrap text-success"><?php echo formatMoney($item['paid_amount']); ?></td>
                                <td class="text-nowrap">
                                    <?php echo paymentStatusBadge($item['payment_status']); ?>
                                    <small class="d-block text-muted">
                                        Còn <?php echo formatMoney($remaining($item['total_price'], $item['paid_amount'])); ?>
                                    </small>
                                </td>
                                <td class="text-end text-nowrap">
                                    <a class="btn btn-sm btn-outline-primary"
                                       href="<?php echo route('admin/bookings/' . (int)$item['first_booking_id']); ?>">Chi tiết gói</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
@endsection
