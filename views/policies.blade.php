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
@include('partials.public-nav', ['activeNav' => 'policies'])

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
