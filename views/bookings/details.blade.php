<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Thông tin người đặt sân</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?php echo route('site-theme'); ?>" rel="stylesheet">
    <style>
        .form-check .form-check-input.cancellation-policy-checkbox {
            appearance: none;
            -webkit-appearance: none;
            width: 1.15rem;
            height: 1.15rem;
            border: 1px solid #adb5bd;
            border-radius: 50%;
            background: #fff;
            display: inline-grid;
            place-content: center;
            cursor: pointer;
        }
        .form-check .form-check-input.cancellation-policy-checkbox::after {
            content: "\2713";
            color: #fff;
            font-size: .75rem;
            font-weight: 700;
            line-height: 1;
            transform: scale(0);
        }
        .form-check .form-check-input.cancellation-policy-checkbox:checked {
            border-color: #198754;
            background: #198754;
        }
        .form-check .form-check-input.cancellation-policy-checkbox:checked::after {
            transform: scale(1);
        }
        .form-check .form-check-input.cancellation-policy-checkbox:focus-visible {
            outline: 3px solid rgba(25, 135, 84, .25);
            outline-offset: 2px;
        }
    </style>
</head>
<body class="bg-light">
@include('partials.public-nav', ['activeNav' => ''])

<main class="container py-4 py-md-5" style="max-width: 760px;">
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body py-3">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                <ol class="d-flex flex-wrap gap-2 mb-0 ps-0 list-unstyled small">
                    <li><span class="badge bg-success">1</span> Chọn sân</li>
                    <li><span class="badge bg-success">2</span> Kiểm tra sân</li>
                    <li><span class="badge bg-success">3</span> Gửi yêu cầu</li>
                    <li><span class="badge bg-secondary">4</span> Thanh toán cọc</li>
                    <li><span class="badge bg-secondary">5</span> Admin xác nhận</li>
                    <li><span class="badge bg-secondary">6</span> Hoàn tất đặt sân</li>
                </ol>
                <span class="badge bg-warning text-dark" id="checkoutCountdown">Còn 05:00</span>
            </div>
        </div>
    </div>
    <div class="mb-4">
        <a class="text-decoration-none"
           href="<?php echo route('pitches/' . (int)$pitch['id'] . '?date=' . urlencode($bookingDate) . '&court=' . (int)$courtNumber); ?>">
            &larr; Quay lại chọn khung giờ
        </a>
        <h1 class="h2 fw-bold mt-3 mb-1">Thông tin người đặt sân</h1>
        <p class="text-secondary mb-0">Kiểm tra lịch đã chọn và nhập thông tin liên hệ trước khi thanh toán.</p>
    </div>

    <?php if ($success): ?><div class="alert alert-success" role="alert"><?php echo e($success); ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger" role="alert"><?php echo e($error); ?></div><?php endif; ?>

    <section class="card border-0 shadow-sm mb-4">
        <div class="card-body p-4">
            <h2 class="h5 fw-bold mb-3">Lịch đặt đã chọn</h2>
            <dl class="row mb-0">
                <dt class="col-sm-5">Sân</dt>
                <dd class="col-sm-7"><?php echo e($pitch['name']); ?> — Sân <?php echo (int)$courtNumber; ?></dd>
                <dt class="col-sm-5">Ngày / tháng</dt>
                <dd class="col-sm-7">
                    <?php if ($bookingMode !== 'single'): ?>
                        Từ <?php echo e(formatDate($bookingStartDate)); ?> đến <?php echo e(formatDate($bookingEndDate)); ?>
                        (<?php echo (int)$bookingCount; ?> <?php echo $bookingMode === 'monthly_weekdays' ? 'buổi' : 'ngày'; ?>)
                    <?php else: ?>
                        <?php echo e(formatDate($bookingDate)); ?>
                    <?php endif; ?>
                </dd>
                <?php if ($bookingMode === 'monthly_weekdays' && !empty($bookingWeekdayLabels)): ?>
                    <dt class="col-sm-5">Ngày lặp hàng tuần</dt>
                    <dd class="col-sm-7"><?php echo e(implode(', ', $bookingWeekdayLabels)); ?></dd>
                <?php endif; ?>
                <?php if ($bookingMode === 'monthly_weekdays' && !empty($bookingWeekdayTimeLabels)): ?>
                    <dt class="col-sm-5">Khung giờ theo thứ</dt>
                    <dd class="col-sm-7">
                        <?php foreach ($bookingWeekdayTimeLabels as $timeLabel): ?>
                            <div><?php echo e($timeLabel); ?></div>
                        <?php endforeach; ?>
                    </dd>
                <?php else: ?>
                    <dt class="col-sm-5">Giờ</dt>
                    <dd class="col-sm-7"><?php echo e($startTime); ?>–<?php echo e($endTime); ?></dd>
                <?php endif; ?>
                <dt class="col-sm-5">Tổng tiền</dt>
                <dd class="col-sm-7"><?php echo e(formatMoney($total)); ?></dd>
                <dt class="col-sm-5">Tiền cọc dự kiến</dt>
                <dd class="col-sm-7"><?php echo e(formatMoney($deposit)); ?></dd>
            </dl>
        </div>
    </section>

    <section class="card border-0 shadow-sm">
        <div class="card-body p-4">
            <form method="post" action="<?php echo route('bookings/details/' . $token); ?>">
                <input type="hidden" name="_csrf_token" value="<?php echo e(csrfToken()); ?>">
                <div class="mb-3">
                    <label class="form-label fw-semibold" for="customer_name">Họ tên người đặt <span class="text-danger">*</span></label>
                    <input type="text" id="customer_name" name="customer_name" class="form-control" required
                           minlength="2" maxlength="100" autocomplete="name"
                           value="<?php echo e($old['customer_name'] ?? $currentUser['full_name']); ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold" for="customer_phone">Số điện thoại <span class="text-danger">*</span></label>
                    <input type="tel" id="customer_phone" name="customer_phone" class="form-control" required
                           pattern="^0[0-9]{9,10}$" autocomplete="tel"
                           value="<?php echo e($old['customer_phone'] ?? ($currentUser['phone'] ?? '')); ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold" for="customer_email">Email đã xác thực <span class="text-danger">*</span></label>
                    <input type="email" id="customer_email" name="customer_email" class="form-control" autocomplete="email"
                           value="<?php echo e($currentUser['email'] ?? ''); ?>" readonly required>
                    <div class="form-text">Thông báo đặt sân sẽ được gửi đến email tài khoản đã xác thực. Muốn đổi email, cập nhật trong <a href="<?php echo route('my-account'); ?>">Thông tin tài khoản</a>.</div>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold" for="notes">Ghi chú (tùy chọn)</label>
                    <textarea id="notes" name="notes" rows="3" maxlength="500" class="form-control"><?php echo e($old['notes'] ?? ''); ?></textarea>
                </div>
                <div class="form-check mb-4">
                    <input class="form-check-input cancellation-policy-checkbox" type="checkbox" id="cancellation_policy_accepted"
                           name="cancellation_policy_accepted" value="1"
                           required
                           aria-describedby="cancellationPolicyError"
                           aria-invalid="<?php echo !empty($old['cancellation_policy_error']) ? 'true' : 'false'; ?>"
                           <?php echo !empty($old['cancellation_policy_accepted']) ? 'checked' : ''; ?>>
                    <label class="form-check-label" for="cancellation_policy_accepted">
                        Tôi đã đọc và đồng ý với chính sách hủy sân sẽ mất tiền cọc&nbsp;<span class="text-danger">*</span>
                    </label>
                </div>
                <div id="cancellationPolicyError" class="small text-danger mt-n3 mb-3 <?php echo !empty($old['cancellation_policy_error']) ? '' : 'd-none'; ?>" aria-live="polite">
                    Vui lòng xác nhận chính sách hủy sân để tiếp tục.
                </div>
                <button type="submit" class="btn btn-success btn-lg w-100 fw-bold">
                    Xác nhận thông tin, tiếp tục thanh toán
                </button>
            </form>
        </div>
    </section>
</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
<script>
(function () {
    const expiresAt = <?php echo (int)$expiresAt; ?> * 1000;
    const countdown = document.getElementById('checkoutCountdown');
    function update() {
        const remaining = Math.max(0, Math.floor((expiresAt - Date.now()) / 1000));
        countdown.textContent = 'Còn ' + String(Math.floor(remaining / 60)).padStart(2, '0') + ':' + String(remaining % 60).padStart(2, '0');
        if (remaining === 0) {
            countdown.className = 'badge bg-danger';
        }
    }
    update();
    setInterval(update, 1000);

    const policyCheckbox = document.getElementById('cancellation_policy_accepted');
    const policyError = document.getElementById('cancellationPolicyError');
    const bookingForm = policyCheckbox.form;
    const submitButton = bookingForm.querySelector('button[type="submit"]');
    let isSubmitting = false;
    function showPolicyError() {
        policyError.classList.remove('d-none');
        policyCheckbox.setAttribute('aria-invalid', 'true');
    }
    function preventUnconfirmedSubmission(event) {
        if (!policyCheckbox.checked) {
            event.preventDefault();
            showPolicyError();
            policyCheckbox.focus();
        }
    }
    bookingForm.querySelector('button[type="submit"]').addEventListener('click', function (event) {
        if (!policyCheckbox.checked && bookingForm.checkValidity()) {
            preventUnconfirmedSubmission(event);
        }
    });
    bookingForm.addEventListener('submit', function (event) {
        if (isSubmitting) {
            event.preventDefault();
            return;
        }
        if (!bookingForm.checkValidity()) {
            event.preventDefault();
            bookingForm.reportValidity();
            preventUnconfirmedSubmission(event);
            return;
        }
        if (!policyCheckbox.checked) {
            event.preventDefault();
            showPolicyError();
            policyCheckbox.focus();
            return;
        }
        isSubmitting = true;
        submitButton.disabled = true;
        submitButton.textContent = 'Đang chuyển sang thanh toán...';
    });
    policyCheckbox.addEventListener('change', function () {
        if (policyCheckbox.checked) {
            policyError.classList.add('d-none');
            policyCheckbox.setAttribute('aria-invalid', 'false');
        }
    });
})();
</script>
<script src="<?php echo route('site-sync'); ?>" defer></script>
</body>
</html>
