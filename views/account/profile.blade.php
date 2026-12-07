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
                    <div class="fw-semibold"><?php echo e($currentUser['email'] ?? 'Chưa cập nhật'); ?></div>
                </div>
            </div>
        </div>
    </section>
</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
