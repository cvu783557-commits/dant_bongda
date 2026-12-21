<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng nhập — Ball247</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        html, body {
            font-family: "Segoe UI", Tahoma, Arial, sans-serif;
            background: linear-gradient(135deg, #198754 0%, #157347 100%);
            min-height: 100vh;
            color: #1f2937;
        }
        body, input, button {
            font-family: "Segoe UI", Tahoma, Arial, sans-serif;
        }
        .login-card {
            border-radius: 16px;
            border: 0;
            backdrop-filter: blur(10px);
            box-shadow: 0 20px 60px rgba(0,0,0,0.25);
        }
        .brand-mark {
            width: 220px;
            max-width: 100%;
            height: auto;
            margin-bottom: 16px;
        }
    </style>
    <link href="<?php echo route('site-theme'); ?>" rel="stylesheet">
    <style>
        body.login-page {
            position: relative;
            isolation: isolate;
            min-height: 100vh;
            overflow-x: hidden;
            background:
                radial-gradient(ellipse at 12% 18%, rgba(198, 232, 93, .2), transparent 32%),
                radial-gradient(ellipse at 86% 82%, rgba(48, 132, 83, .4), transparent 38%),
                linear-gradient(135deg, #102d22 0%, #174b35 52%, #1d5b3e 100%) !important;
        }
        body.login-page::before {
            content: "";
            position: fixed;
            inset: 5vh 4vw;
            z-index: -1;
            border: 1px solid rgba(255, 255, 255, .13);
            border-radius: 20px;
            background:
                linear-gradient(90deg, transparent calc(50% - .5px), rgba(255, 255, 255, .12) 50%, transparent calc(50% + .5px)),
                radial-gradient(circle at center, transparent 0 82px, rgba(255, 255, 255, .12) 83px 84px, transparent 85px);
            pointer-events: none;
        }
        .login-page .login-card {
            background: rgba(255, 255, 255, .97);
            box-shadow: 0 24px 70px rgba(5, 28, 17, .32);
        }
    </style>
</head>
<body class="login-page">

<div class="container py-5">
    <div class="row justify-content-center align-items-center" style="min-height: 90vh;">
        <div class="col-lg-5 col-md-7">
            <div class="login-card card p-5">
                <div class="text-center mb-4">
                    <img class="brand-mark" src="<?php echo route('site-logo'); ?>" alt="Ball247">
                    <h3 class="fw-bold mb-1">Ball247</h3>
                    <p class="text-muted mb-4">Đăng nhập bằng tài khoản USER hoặc ADMIN</p>
                </div>

                <?php if ($success): ?>
                    <div class="alert alert-success" role="alert"><?php echo $success; ?></div>
                <?php endif; ?>
                <?php if ($error): ?>
                    <div class="alert alert-danger" role="alert"><?php echo $error; ?></div>
                <?php endif; ?>

                <form method="post" action="<?php echo route('login'); ?>">
                    <input type="hidden" name="_csrf_token" value="<?php echo e($csrfToken); ?>">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Tên đăng nhập</label>
                        <input type="text" name="username" class="form-control form-control-lg" required
                               placeholder="Tên đăng nhập"
                               value="<?php echo htmlspecialchars($old['username'] ?? ''); ?>">
                    </div>
                    <div class="mb-4">
                        <label class="form-label fw-semibold">Mật khẩu</label>
                        <input type="password" name="password" class="form-control form-control-lg" required
                               placeholder="Nhập mật khẩu">
                    </div>
                    <button type="submit" class="btn btn-success btn-lg w-100 fw-bold mb-3">Đăng nhập</button>

                    <div class="text-center mt-4">
                        <a href="<?php echo route('register'); ?>" class="text-decoration-none small text-success">Chưa có tài khoản? Đăng ký USER</a>
                    </div>
                    <div class="text-center mt-2">
                        <a href="<?php echo route('/'); ?>" class="text-decoration-none small text-success">← Về trang chủ đặt sân</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
