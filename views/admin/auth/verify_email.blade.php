<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Xác thực email — Ball247</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?php echo route('site-theme'); ?>" rel="stylesheet">
</head>
<body class="bg-light">
<main class="container py-5" style="max-width:560px;">
    <div class="card border-0 shadow-sm">
        <div class="card-body p-4 p-md-5 text-center">
            <h1 class="h3 fw-bold mb-3">Xác thực email</h1>
            <?php if ($tokenValid): ?>
                <p class="text-secondary">Nhấn nút bên dưới để xác nhận bạn có thể truy cập địa chỉ email này. Liên kết chỉ dùng một lần.</p>
                <form method="post" action="<?php echo route('verify-email/' . $token); ?>">
                    <input type="hidden" name="_csrf_token" value="<?php echo e($csrfToken); ?>">
                    <button class="btn btn-success fw-bold" type="submit">Xác thực email</button>
                </form>
            <?php else: ?>
                <div class="alert alert-warning">Liên kết không hợp lệ hoặc đã hết hạn. Đăng nhập và gửi lại yêu cầu xác thực.</div>
                <a class="btn btn-outline-success" href="<?php echo route('login'); ?>">Đăng nhập</a>
            <?php endif; ?>
        </div>
    </div>
</main>
</body>
</html>
