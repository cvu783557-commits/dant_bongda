<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đặt sân 11 người - Ball247</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?php echo route('site-theme'); ?>" rel="stylesheet">
</head>
<body>
@include('partials.public-nav', ['activeNav' => 'pitch11'])

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-9">
            <div class="d-flex justify-content-between align-items-center gap-3 mb-4 flex-wrap">
                <div>
                    <h2 class="fw-bold mb-1">Đặt sân 11 người</h2>
                    <p class="text-muted mb-0">Sân 11 được ghép từ hai sân sau khi admin xác nhận cả hai còn trống.</p>
                </div>
                <a class="btn btn-outline-secondary" href="<?php echo route('/'); ?>">Danh sách sân</a>
            </div>

            <?php if ($success): ?>
                <div class="alert alert-success" role="alert"><?php echo e($success); ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-danger" role="alert"><?php echo e($error); ?></div>
            <?php endif; ?>

            <div class="alert alert-info">
                Chọn ngày và giờ cho sân 11 (ghép 2 sân). Admin sẽ kiểm tra lịch của cả hai sân và chỉ tiến hành ghép khi còn trống. Bước này chưa thu tiền; sau khi ghép và chốt giá, bạn tiếp tục xác nhận đặt sân và thanh toán cọc VNPay 30%.
            </div>

            <div class="card border-0 shadow-sm mb-5">
                <div class="card-body p-4">
                    <div class="mb-3">
                        <span class="badge text-bg-success fs-6">Sân 11 người · ghép từ 2 sân</span>
                    </div>
                    <form method="post" action="<?php echo route('pitches/book-11'); ?>">
                        <input type="hidden" name="_csrf_token" value="<?php echo e($csrfToken); ?>">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold" for="request-name">Họ tên</label>
                                <input id="request-name" class="form-control" name="customer_name" maxlength="100" required
                                       value="<?php echo e($old['customer_name'] ?? $currentUser['full_name'] ?? ''); ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold" for="request-phone">Số điện thoại</label>
                                <input id="request-phone" class="form-control" name="customer_phone" inputmode="tel"
                                       pattern="0[0-9]{9,10}" maxlength="11" required
                                       value="<?php echo e($old['customer_phone'] ?? $currentUser['phone'] ?? ''); ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold" for="request-email">Email (không bắt buộc)</label>
                                <input id="request-email" class="form-control" type="email" name="customer_email"
                                       maxlength="100" value="<?php echo e($old['customer_email'] ?? $currentUser['email'] ?? ''); ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold" for="request-date">Ngày muốn đặt</label>
                                <input id="request-date" class="form-control" type="date" name="merge_date"
                                       min="<?php echo date('Y-m-d'); ?>" required
                                       value="<?php echo e($old['merge_date'] ?? date('Y-m-d')); ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold" for="request-start">Bắt đầu</label>
                                <select id="request-start" class="form-select" name="start_time" required>
                                    <?php for ($hour = 0; $hour <= 22; $hour++): ?>
                                        <?php $time = sprintf('%02d:00', $hour); ?>
                                        <option value="<?php echo $time; ?>" <?php echo ($old['start_time'] ?? '00:00') === $time ? 'selected' : ''; ?>><?php echo $time; ?></option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold" for="request-end">Kết thúc</label>
                                <select id="request-end" class="form-select" name="end_time" required>
                                    <?php for ($hour = 0; $hour <= 23; $hour++): ?>
                                        <?php $time = sprintf('%02d:00', $hour); ?>
                                        <option value="<?php echo $time; ?>" <?php echo ($old['end_time'] ?? '00:00') === $time ? 'selected' : ''; ?>><?php echo $time; ?></option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-semibold" for="request-note">Ghi chú (không bắt buộc)</label>
                                <textarea id="request-note" class="form-control" name="note" rows="3" maxlength="500"><?php echo e($old['note'] ?? ''); ?></textarea>
                            </div>
                        </div>
                        <div class="text-end mt-4">
                            <button class="btn btn-success px-4" type="submit">Gửi yêu cầu đặt sân 11</button>
                        </div>
                    </form>
                </div>
            </div>

            <h4 class="fw-bold mb-3">Yêu cầu của tôi</h4>
            <?php if (!$requests): ?>
                <div class="text-muted">Bạn chưa có yêu cầu nào.</div>
            <?php else: ?>
                <div class="d-grid gap-3">
                    <?php foreach ($requests as $request): ?>
                        <?php
                            $statusLabels = [
                                'pending' => ['Đang chờ admin kiểm tra', 'warning'],
                                'matched' => ['Đã ghép sân', 'success'],
                                'cancelled' => ['Không thể ghép / đã hủy', 'secondary'],
                            ];
                            [$statusLabel, $statusColor] = $statusLabels[$request['status']] ?? $statusLabels['pending'];
                        ?>
                        <div class="card border-0 shadow-sm">
                            <div class="card-body">
                                <div class="d-flex justify-content-between gap-3 flex-wrap">
                                    <div>
                                        <div class="fw-bold"><?php echo e(formatDate($request['merge_date'])); ?> · <?php echo e(substr($request['start_time'], 0, 5)); ?>–<?php echo e(substr($request['end_time'], 0, 5)); ?></div>
                                        <div class="small text-muted">Yêu cầu #<?php echo (int)$request['id']; ?></div>
                                    </div>
                                    <span class="badge text-bg-<?php echo e($statusColor); ?>"><?php echo e($statusLabel); ?></span>
                                </div>
                                <?php if ($request['status'] === 'matched' && !empty($request['merged_pitch_id'])): ?>
                                    <?php
                                        $duration = (strtotime($request['end_time']) - strtotime($request['start_time'])) / 3600;
                                        $deposit = (int)ceil((float)$request['price_per_hour'] * $duration * 0.30);
                                    ?>
                                    <p class="my-2">Đã ghép: <strong><?php echo e($request['merged_name']); ?></strong> · <?php echo formatMoney($request['price_per_hour']); ?>/giờ · Cọc 30% dự kiến: <strong><?php echo formatMoney($deposit); ?></strong>.</p>
                                    <?php if (!empty($request['booking_id'])): ?>
                                        <?php if ($request['booking_status'] === 'pending' && $request['booking_payment_status'] === 'unpaid'): ?>
                                            <p class="small text-warning-emphasis mb-2">Đơn đặt sân #<?php echo (int)$request['booking_id']; ?> đang chờ thanh toán cọc.</p>
                                            <form method="post" action="<?php echo route('pitches/book-11/' . (int)$request['id'] . '/checkout'); ?>">
                                                <input type="hidden" name="_csrf_token" value="<?php echo e($csrfToken); ?>">
                                                <button class="btn btn-sm btn-success" type="submit">Thanh toán cọc 30%</button>
                                            </form>
                                        <?php else: ?>
                                            <p class="small text-success mb-2">Đơn đặt sân #<?php echo (int)$request['booking_id']; ?> đã được tạo.</p>
                                            <a class="btn btn-sm btn-outline-success" href="<?php echo route('my-bookings'); ?>">Xem đơn đặt sân</a>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <form method="post" action="<?php echo route('pitches/book-11/' . (int)$request['id'] . '/checkout'); ?>">
                                            <input type="hidden" name="_csrf_token" value="<?php echo e($csrfToken); ?>">
                                            <button class="btn btn-sm btn-success" type="submit">Đặt sân và thanh toán cọc 30%</button>
                                        </form>
                                    <?php endif; ?>
                                <?php endif; ?>
                                <?php if (!empty($request['note'])): ?>
                                    <div class="small text-muted mt-2">Ghi chú: <?php echo e($request['note']); ?></div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<footer class="border-top py-4 bg-light mt-5">
    <div class="container text-center text-secondary small">
        © <?php echo date('Y'); ?> Ball247 — Hệ thống đặt sân bóng online
    </div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?php echo route('site-sync'); ?>" defer></script>
</body>
</html>
