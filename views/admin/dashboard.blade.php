@extends('layouts.admin')
@section('title', 'Tổng quan - Quản lý đặt sân')
@section('content')

<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="fw-bold mb-0">Tổng quan <span class="text-muted fs-6 fw-normal">(Hôm nay: <?php echo formatDate($today); ?>)</span></h3>
    <div class="d-flex gap-2">
        <a href="<?php echo route('admin/bookings/calendar'); ?>" class="btn btn-outline-success">📅 Xem lịch sân</a>
        <?php if (!empty($canCreate)): ?>
            <a href="<?php echo route('admin/bookings/create'); ?>" class="btn btn-success">➕ Thêm lịch đặt</a>
        <?php endif; ?>
    </div>
</div>

<?php if ($success): ?>
    <div class="alert alert-success" role="alert"><?php echo $success; ?></div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert alert-danger" role="alert"><?php echo $error; ?></div>
<?php endif; ?>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-lg-2">
        <div class="card border-0 shadow-sm bg-info text-white h-100">
            <div class="card-body">
                <div class="small opacity-75">Lịch hôm nay</div>
                <div class="display-6 fw-bold mt-1"><?php echo (int)$totalToday; ?></div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-lg-2">
        <div class="card border-0 shadow-sm bg-warning text-dark h-100">
            <div class="card-body">
                <div class="small opacity-75">Chờ xác nhận</div>
                <div class="display-6 fw-bold mt-1"><?php echo (int)$countPending; ?></div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-lg-2">
        <div class="card border-0 shadow-sm bg-primary text-white h-100">
            <div class="card-body">
                <div class="small opacity-75">Đang sử dụng</div>
                <div class="display-6 fw-bold mt-1"><?php echo (int)$countInProgress; ?></div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-lg-2">
        <div class="card border-0 shadow-sm bg-success text-white h-100">
            <div class="card-body">
                <div class="small opacity-75">Hoàn thành</div>
                <div class="display-6 fw-bold mt-1"><?php echo (int)$countCompleted; ?></div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-lg-2">
        <div class="card border-0 shadow-sm bg-danger text-white h-100">
            <div class="card-body">
                <div class="small opacity-75">Đã hủy</div>
                <div class="display-6 fw-bold mt-1"><?php echo (int)$countCancelled; ?></div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-lg-2">
        <div class="card border-0 shadow-sm bg-secondary text-white h-100">
            <div class="card-body">
                <div class="small opacity-75">Sân đang trống</div>
                <div class="display-6 fw-bold mt-1"><?php echo (int)$countFreeNow; ?>/<?php echo (int)$totalActive; ?></div>
            </div>
        </div>
    </div>
</div>

<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h5 class="fw-bold mb-1">Thống kê theo thời gian</h5>
        <small class="text-muted"><?php echo formatDate($periodFrom); ?><?php echo $periodFrom !== $periodTo ? ' - ' . formatDate($periodTo) : ''; ?></small>
    </div>
    <div class="d-flex align-items-end gap-2">
        <form method="get" action="<?php echo route('admin/dashboard'); ?>" class="d-flex align-items-end gap-2">
            <input type="hidden" name="period" value="<?php echo e($period); ?>">
            <?php if ($period === 'month'): ?>
                <input type="month" class="form-control form-control-sm" name="month"
                       value="<?php echo substr($periodFrom, 0, 7); ?>"
                       onchange="this.form.submit()" aria-label="Chọn tháng">
            <?php else: ?>
                <input type="date" class="form-control form-control-sm" name="date"
                       value="<?php echo e($periodFrom); ?>"
                       onchange="this.form.submit()" aria-label="Chọn ngày">
                <?php if ($period === 'range'): ?>
                    <div>
                        <label class="small text-muted mb-1" for="periodDays">Số ngày</label>
                        <input type="number" class="form-control form-control-sm" id="periodDays" name="days"
                               min="2" max="31" step="1" value="<?php echo (int)$periodDays; ?>"
                               onchange="this.form.submit()" aria-label="Số ngày liên tiếp">
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </form>
        <div class="btn-group" role="group" aria-label="Chọn khoảng thống kê">
            <a href="<?php echo route('admin/dashboard?period=day'); ?>" class="btn <?php echo $period === 'day' ? 'btn-primary' : 'btn-outline-primary'; ?>">Ngày</a>
            <a href="<?php echo route('admin/dashboard?period=week'); ?>" class="btn <?php echo $period === 'week' ? 'btn-primary' : 'btn-outline-primary'; ?>">Tuần</a>
            <a href="<?php echo route('admin/dashboard?period=month'); ?>" class="btn <?php echo $period === 'month' ? 'btn-primary' : 'btn-outline-primary'; ?>">Tháng</a>
            <a href="<?php echo route('admin/dashboard?period=range'); ?>" class="btn <?php echo $period === 'range' ? 'btn-primary' : 'btn-outline-primary'; ?>">Nhiều ngày</a>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-transparent d-flex justify-content-between align-items-center">
        <h5 class="fw-bold mb-0">Biểu đồ doanh thu - <?php echo $periodLabel; ?></h5>
        <span class="fw-bold text-success"><?php echo formatMoney($periodRevenue['total_revenue']); ?></span>
    </div>
    <div class="card-body">
        <canvas id="revenueChart" height="110"></canvas>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-sm-6 col-lg-6">
        <div class="card border-0 shadow-sm bg-white h-100">
            <div class="card-body">
                <div class="small text-muted mb-1">Doanh thu hôm nay (đã thu)</div>
                <div class="h2 fw-bold text-success"><?php echo formatMoney($revenueToday['total_revenue']); ?></div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-lg-6">
        <div class="card border-0 shadow-sm bg-white h-100">
            <div class="card-body">
                <div class="small text-muted mb-1">Tổng giá trị đặt hôm nay (chưa hủy)</div>
                <div class="h2 fw-bold text-primary"><?php echo formatMoney($revenueToday['total_booked']); ?></div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-sm-6 col-lg-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="small text-muted mb-1">Doanh thu <?php echo strtolower($periodLabel); ?></div>
                <div class="h2 fw-bold text-success mb-0"><?php echo formatMoney($periodRevenue['total_revenue']); ?></div>
                <small class="text-muted"><?php echo formatMoney($periodRevenue['total_booked']); ?> giá trị đặt chưa hủy</small>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm h-100" role="button" tabindex="0"
             data-bs-toggle="modal" data-bs-target="#mostBookedPitchesModal"
             style="cursor:pointer">
            <div class="card-header bg-transparent">
                <h5 class="fw-bold mb-0">Sân đặt nhiều nhất - <?php echo $periodLabel; ?></h5>
            </div>
            <div class="card-body p-0">
                <?php if (count($mostBookedPitches) === 0): ?>
                    <div class="p-4 text-center text-muted">Chưa có dữ liệu</div>
                <?php else: ?>
                    <?php $topPitch = $mostBookedPitches[0]; ?>
                    <div class="p-4 d-flex justify-content-between align-items-center">
                        <div>
                            <div class="h5 fw-bold text-primary mb-1"><?php echo e($topPitch['name']); ?></div>
                            <small class="text-muted"><?php echo formatMoney($topPitch['total_value']); ?> tổng giá trị</small>
                        </div>
                        <div class="text-end">
                            <div class="h4 fw-bold text-primary mb-0"><?php echo (int)$topPitch['booking_count']; ?></div>
                            <small class="text-muted">lượt đặt</small>
                        </div>
                    </div>
                    <div class="px-4 pb-3 text-primary small fw-semibold">Nhấn để xem danh sách →</div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm h-100" role="button" tabindex="0"
             data-bs-toggle="modal" data-bs-target="#mostBookedHoursModal"
             style="cursor:pointer">
            <div class="card-header bg-transparent">
                <h5 class="fw-bold mb-0">Giờ đặt nhiều nhất - <?php echo $periodLabel; ?></h5>
            </div>
            <div class="card-body p-0">
                <?php if (count($mostBookedHours) === 0): ?>
                    <div class="p-4 text-center text-muted">Chưa có dữ liệu</div>
                <?php else: ?>
                    <?php
                        $topHour = $mostBookedHours[0];
                        $topStartHour = str_pad((string)$topHour['hour_value'], 2, '0', STR_PAD_LEFT);
                        $topEndHour = str_pad((string)(($topHour['hour_value'] + 1) % 24), 2, '0', STR_PAD_LEFT);
                    ?>
                    <div class="p-4 d-flex justify-content-between align-items-center">
                        <div>
                            <div class="h5 fw-bold text-primary mb-1"><?php echo $topStartHour . ':00 - ' . $topEndHour . ':00'; ?></div>
                            <small class="text-muted"><?php echo number_format($topHour['total_hours'], 1); ?> giờ đặt</small>
                        </div>
                        <div class="text-end">
                            <div class="h4 fw-bold text-primary mb-0"><?php echo (int)$topHour['booking_count']; ?></div>
                            <small class="text-muted">lượt đặt</small>
                        </div>
                    </div>
                    <div class="px-4 pb-3 text-primary small fw-semibold">Nhấn để xem danh sách →</div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="mostBookedPitchesModal" tabindex="-1" aria-labelledby="mostBookedPitchesModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="mostBookedPitchesModalLabel">Danh sách sân đặt nhiều nhất - <?php echo $periodLabel; ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body p-0">
                <?php if (count($mostBookedPitches) === 0): ?>
                    <div class="p-4 text-center text-muted">Chưa có dữ liệu</div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th style="width:70px">Hạng</th>
                                    <th>Tên sân</th>
                                    <th class="text-end">Lượt đặt</th>
                                    <th class="text-end">Tổng giá trị</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($mostBookedPitches as $index => $pitch): ?>
                                    <tr>
                                        <td><span class="badge bg-primary rounded-pill"><?php echo $index + 1; ?></span></td>
                                        <td class="fw-semibold"><?php echo e($pitch['name']); ?></td>
                                        <td class="text-end fw-bold text-primary"><?php echo (int)$pitch['booking_count']; ?></td>
                                        <td class="text-end fw-semibold"><?php echo formatMoney($pitch['total_value']); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="mostBookedHoursModal" tabindex="-1" aria-labelledby="mostBookedHoursModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="mostBookedHoursModalLabel">Danh sách giờ đặt nhiều nhất - <?php echo $periodLabel; ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body p-0">
                <?php if (count($mostBookedHours) === 0): ?>
                    <div class="p-4 text-center text-muted">Chưa có dữ liệu</div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th style="width:70px">Hạng</th>
                                    <th>Khung giờ</th>
                                    <th class="text-end">Lượt đặt</th>
                                    <th class="text-end">Tổng giờ đặt</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($mostBookedHours as $index => $hour): ?>
                                    <?php
                                        $startHour = str_pad((string)$hour['hour_value'], 2, '0', STR_PAD_LEFT);
                                        $endHour = str_pad((string)(($hour['hour_value'] + 1) % 24), 2, '0', STR_PAD_LEFT);
                                    ?>
                                    <tr>
                                        <td><span class="badge bg-primary rounded-pill"><?php echo $index + 1; ?></span></td>
                                        <td class="fw-semibold"><?php echo $startHour . ':00 - ' . $endHour . ':00'; ?></td>
                                        <td class="text-end fw-bold text-primary"><?php echo (int)$hour['booking_count']; ?></td>
                                        <td class="text-end"><?php echo number_format($hour['total_hours'], 1); ?> giờ</td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-transparent d-flex justify-content-between align-items-center">
                <h5 class="fw-bold mb-0">Đơn đặt hôm nay / gần đây nhất</h5>
                <a href="<?php echo route('admin/bookings'); ?>" class="btn btn-sm btn-outline-success">Xem tất cả →</a>
            </div>
            <div class="card-body p-0">
                <?php if (count($recentBookings) === 0): ?>
                    <div class="p-4 text-center text-muted">Chưa có đơn đặt nào</div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Mã đơn</th>
                                    <th>Khách hàng</th>
                                    <th>Sân / Ngày</th>
                                    <th>Giờ</th>
                                    <th>Tiền</th>
                                    <th>Trạng thái</th>
                                    <th class="text-end">Thao tác</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentBookings as $b): ?>
                                    <tr>
                                        <td class="fw-semibold"><?php echo bookingCode($b['id']); ?></td>
                                        <td>
                                            <div class="fw-semibold"><?php echo e($b['customer_name']); ?></div>
                                            <small class="text-muted"><?php echo e($b['customer_phone']); ?></small>
                                        </td>
                                        <td>
                                            <div><?php echo e($b['pitch_name']); ?></div>
                                            <small class="text-muted"><?php echo formatDate($b['booking_date']); ?></small>
                                        </td>
                                        <td><span class="fw-semibold"><?php echo formatTime($b['start_time']).' - '.formatTime($b['end_time']); ?></span></td>
                                        <td class="fw-semibold text-success"><?php echo formatMoney($b['total_price']); ?></td>
                                        <td><?php echo bookingStatusBadge($b['status']); ?><div class="mt-1"><?php echo paymentStatusBadge($b['payment_status']); ?></div></td>
                                        <td class="text-end">
                                            <a href="<?php echo route('admin/bookings/' . $b['id']); ?>" class="btn btn-sm btn-outline-primary">Chi tiết</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-transparent">
                <h5 class="fw-bold mb-0">Danh sách sân</h5>
            </div>
            <div class="card-body p-0">
                <?php if (count($pitches) === 0): ?>
                    <div class="p-4 text-center text-muted">Chưa có sân</div>
                <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($pitches as $p): ?>
                            <div class="list-group-item px-4 d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="fw-semibold"><?php echo e($p['name']); ?></div>
                                    <small class="text-muted">Sân <?php echo (int)$p['type']; ?> người</small>
                                </div>
                                <div class="text-success fw-bold"><?php echo formatMoney($p['price_per_hour']); ?><span class="text-muted fw-normal small">/giờ</span></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const canvas = document.getElementById('revenueChart');
    if (!canvas || typeof Chart === 'undefined') return;

    new Chart(canvas, {
        type: 'bar',
        data: {
            labels: <?php echo json_encode($revenueChartLabels, JSON_UNESCAPED_UNICODE); ?>,
            datasets: [{
                label: 'Doanh thu',
                data: <?php echo json_encode(array_map('floatval', $revenueChartValues)); ?>,
                backgroundColor: 'rgba(25, 135, 84, 0.72)',
                borderColor: '#198754',
                borderWidth: 1,
                borderRadius: 5,
                maxBarThickness: 48
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return 'Doanh thu: ' + new Intl.NumberFormat('vi-VN', {
                                style: 'currency',
                                currency: 'VND',
                                maximumFractionDigits: 0
                            }).format(context.parsed.y);
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            if (value >= 1000000) return (value / 1000000).toLocaleString('vi-VN') + ' tr';
                            if (value >= 1000) return (value / 1000).toLocaleString('vi-VN') + 'k';
                            return value;
                        }
                    }
                }
            }
        }
    });
});
</script>

@endsection
