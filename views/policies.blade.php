<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo e($policy['title']); ?> - Ball247</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?php echo route('site-theme'); ?>" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-success">
    <div class="container">
        <a class="navbar-brand fw-bold" href="<?php echo route('/'); ?>">
            <img class="site-brand-logo" src="<?php echo route('site-logo'); ?>" alt="Ball247">
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#topNav" aria-controls="topNav" aria-expanded="false" aria-label="Mở menu">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse justify-content-end" id="topNav">
            <ul class="navbar-nav">
                <li class="nav-item"><a class="nav-link" href="<?php echo route('/'); ?>#pitches">Danh sách sân</a></li>
                <li class="nav-item"><a class="nav-link" href="<?php echo route('schedule'); ?>">Xem lịch sân</a></li>
                <li class="nav-item"><a class="nav-link" href="<?php echo route('my-bookings'); ?>">Lịch sử đặt sân</a></li>
                <li class="nav-item"><a class="nav-link" href="<?php echo route('services'); ?>">Dịch vụ</a></li>
                <li class="nav-item"><a class="nav-link active" aria-current="page" href="<?php echo route('policies'); ?>">Chính sách</a></li>
                <?php if (!empty($currentUser)): ?>
                    <?php if (($currentUser['role'] ?? '') === 'USER'): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="<?php echo route('notifications'); ?>">
                                Thông báo<?php if (!empty($notificationCount)): ?> <span class="badge rounded-pill bg-danger"><?php echo (int)$notificationCount; ?></span><?php endif; ?>
                            </a>
                        </li>
                    <?php endif; ?>
                    <li class="nav-item"><span class="nav-link">Xin chào, <?php echo e($currentUser['full_name']); ?> (<?php echo e($currentUser['role']); ?>)</span></li>
                    <?php if (($currentUser['role'] ?? '') === 'ADMIN'): ?>
                        <li class="nav-item"><a class="nav-link" href="<?php echo route('admin/bookings'); ?>">Quản trị</a></li>
                    <?php endif; ?>
                    <li class="nav-item">
                        <form method="post" action="<?php echo route('logout'); ?>">
                            <input type="hidden" name="_csrf_token" value="<?php echo e(csrfToken()); ?>">
                            <button class="nav-link border-0 bg-transparent" type="submit">Đăng xuất</button>
                        </form>
                    </li>
                <?php else: ?>
                    <li class="nav-item"><a class="nav-link" href="<?php echo route('login'); ?>">Đăng nhập</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?php echo route('register'); ?>">Đăng ký</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

<main class="container py-5">
    <div class="mx-auto" style="max-width: 900px;">
        <div class="mb-4">
            <p class="text-success fw-semibold mb-2">BALL247</p>
            <h1 class="fw-bold"><?php echo e($policy['title']); ?></h1>
            <p class="text-muted mb-0">Thông tin và quy định khi sử dụng dịch vụ đặt sân.</p>
        </div>
        <article class="card border-0 shadow-sm">
            <div class="card-body p-4 p-md-5" style="white-space: normal; overflow-wrap: anywhere;">
                <?php echo nl2br(e($policy['content']), false); ?>
            </div>
        </article>
        <?php if (!empty($policy['updated_at'])): ?>
            <p class="text-muted small mt-3">Cập nhật lần cuối: <?php echo e(formatDateTime($policy['updated_at'])); ?></p>
        <?php endif; ?>
    </div>
</main>

<footer class="border-top py-4 bg-light mt-5">
    <div class="container text-center text-secondary small">
        © <?php echo date('Y'); ?> Ball247 — Hệ thống đặt sân bóng online
    </div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?php echo route('site-sync'); ?>" defer></script>
</body>
</html>
