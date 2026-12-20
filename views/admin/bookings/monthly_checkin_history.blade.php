@extends('layouts.admin')
@section('title', 'Lịch sử check-in gói #' . (int)$history['series_id'])
@section('content')

<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h3 class="fw-bold mb-1">Lịch sử check-in gói #<?php echo (int)$history['series_id']; ?></h3>
        <div class="text-muted">
            <?php echo e($history['customer_name'] ?? ''); ?> ·
            <?php echo e($history['pitch_name'] ?? ''); ?> ·
            Sân con <?php echo (int)($history['court_number'] ?? 1); ?>
        </div>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <?php if (!empty($history['sessions'])): ?>
            <a href="<?php echo route('admin/bookings/' . (int)$history['sessions'][0]['id']); ?>"
               class="btn btn-outline-primary">Chi tiết gói</a>
        <?php endif; ?>
        <a href="<?php echo route('admin/monthly-bookings'); ?>" class="btn btn-outline-secondary">← Danh sách gói</a>
    </div>
</div>

<?php if (!empty($success)): ?><div class="alert alert-success" role="alert"><?php echo e($success); ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="alert alert-danger" role="alert"><?php echo e($error); ?></div><?php endif; ?>

<div class="card border-0 shadow-sm mb-3">
    <div class="card-body">
        <form method="get"
              action="<?php echo route('admin/monthly-bookings/' . (int)$history['series_id'] . '/checkin-history'); ?>"
              class="row g-3 align-items-end">
            <div class="col-sm-6 col-lg-3">
                <label for="historyDate" class="form-label">Lọc theo ngày</label>
                <input type="date" id="historyDate" name="date" class="form-control" value="<?php echo e($date); ?>">
            </div>
            <div class="col-12 d-flex gap-2">
                <button type="submit" class="btn btn-success">🔍 Tìm theo ngày</button>
                <a class="btn btn-outline-secondary"
                   href="<?php echo route('admin/monthly-bookings/' . (int)$history['series_id'] . '/checkin-history'); ?>">
                    Đặt lại
                </a>
            </div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <h5 class="fw-bold mb-0">Các buổi trong gói</h5>
        <span class="text-muted small"><?php echo count($sessions); ?> buổi</span>
    </div>
    <?php if (empty($sessions) && $date !== ''): ?>
        <div class="card-body text-muted">
            Không có buổi nào trong gói vào ngày <?php echo e(formatDate($date)); ?>.
        </div>
    <?php elseif (empty($sessions)): ?>
        <div class="card-body text-muted">Gói này chưa có lịch đặt.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Ngày</th>
                        <th>Giờ chơi</th>
                        <th>Tình trạng</th>
                        <th>Thời gian check-in</th>
                        <th>Nhân viên</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($sessions as $session): ?>
                        <tr>
                            <td class="text-nowrap"><?php echo e(formatDate($session['booking_date'])); ?></td>
                            <td class="text-nowrap">
                                <?php echo e(formatTime($session['start_time'])); ?> –
                                <?php echo e(formatTime($session['end_time'])); ?>
                            </td>
                            <td>
                                <span class="badge text-bg-<?php echo e($session['attendance_color']); ?>">
                                    <?php echo e($session['attendance_label']); ?>
                                </span>
                            </td>
                            <td class="text-nowrap">
                                <?php echo !empty($session['checked_in_at'])
                                    ? e(formatDateTime($session['checked_in_at']))
                                    : '—'; ?>
                            </td>
                            <td><?php echo e($session['checkin_staff_name'] ?? '—'); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
@endsection
