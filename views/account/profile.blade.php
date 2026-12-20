<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Thông tin khách hàng</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?php echo route('site-theme'); ?>" rel="stylesheet">
</head>
<body class="bg-light">
@include('partials.public-nav', ['activeNav' => 'account'])
<main class="container py-4 py-md-5">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h1 class="h2 fw-bold mb-1">Thông tin khách hàng</h1>
            <p class="text-secondary mb-0">Thông tin tài khoản của bạn.</p>
        </div>
        <a href="<?php echo route('my-bookings'); ?>" class="btn btn-outline-success">Lịch sử đặt sân</a>
    </div>

    <section class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3">
            <h2 class="h5 fw-bold mb-0">Thông tin tài khoản</h2>
        </div>
        <div class="card-body p-4">
            <?php if ($success): ?><div class="alert alert-success" role="alert"><?php echo e($success); ?></div><?php endif; ?>
            <?php if ($error): ?><div class="alert alert-danger" role="alert"><?php echo e($error); ?></div><?php endif; ?>
            <div class="row g-4">
                <div class="col-md-6">
                    <div class="small text-secondary mb-1">Họ và tên</div>
                    <div class="fw-semibold"><?php echo e($currentUser['full_name'] ?? 'Chưa cập nhật'); ?></div>
                </div>
                <div class="col-md-6">
                    <div class="small text-secondary mb-1">Tên đăng nhập</div>
                    <div class="fw-semibold"><?php echo e($currentUser['username'] ?? 'Chưa cập nhật'); ?></div>
                </div>
                <div class="col-md-6">
                    <div class="small text-secondary mb-1">Số điện thoại</div>
                    <div class="fw-semibold"><?php echo e($currentUser['phone'] ?? 'Chưa cập nhật'); ?></div>
                </div>
                <div class="col-md-6">
                    <div class="small text-secondary mb-1">Email</div>
                    <div class="fw-semibold">
                        <?php echo e($currentUser['email'] ?? 'Chưa cập nhật'); ?>
                        <?php if ($emailVerified): ?>
                            <span class="badge bg-success-subtle text-success">Đã xác thực</span>
                        <?php else: ?>
                            <span class="badge bg-warning-subtle text-warning">Chưa xác thực</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <hr class="my-4">
            <?php if (!empty($pendingEmail)): ?>
                <div class="alert alert-info">
                    Đang chờ xác thực địa chỉ <strong><?php echo e($pendingEmail); ?></strong>.
                    Email hiện tại<?php echo $emailVerified ? ' vẫn dùng được để đặt sân' : ' chưa được xác thực'; ?>.
                </div>
            <?php endif; ?>
            <form method="post" action="<?php echo route('my-account/email-verification'); ?>" class="row g-3">
                <input type="hidden" name="_csrf_token" value="<?php echo e(csrfToken()); ?>">
                <div class="col-md-8">
                    <label class="form-label fw-semibold" for="account_email">Email dùng để đặt sân</label>
                    <input type="email" id="account_email" name="email" class="form-control" maxlength="100"
                           required autocomplete="email"
                           value="<?php echo e($pendingEmail ?: ($currentUser['email'] ?? '')); ?>">
                    <div class="form-text">Gửi liên kết xác thực đến email này. Cần xác thực trước khi đặt sân hoặc đổi email.</div>
                </div>
                <div class="col-md-4 d-flex align-items-end">
                    <button type="submit" class="btn btn-success w-100">
                        <?php echo $emailVerified || !empty($pendingEmail) ? 'Gửi lại liên kết xác thực' : 'Gửi liên kết xác thực'; ?>
                    </button>
                </div>
            </form>
        </div>
    </section>
</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
