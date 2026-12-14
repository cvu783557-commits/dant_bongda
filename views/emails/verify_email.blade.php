<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Xác thực email</title>
</head>
<body style="margin:0;padding:0;background:#f1f5f9;font-family:'Segoe UI',Tahoma,Arial,sans-serif;color:#1f2937;">
    <div style="max-width:600px;margin:0 auto;padding:24px;">
        <div style="background:#198754;color:#fff;border-radius:12px 12px 0 0;padding:24px 28px;">
            <div style="font-size:13px;letter-spacing:1px;text-transform:uppercase;opacity:.85;"><?php echo e($siteName); ?></div>
            <h1 style="font-size:22px;margin:8px 0 0;">Xác thực địa chỉ email</h1>
        </div>
        <div style="background:#fff;padding:28px;">
            <p>Vui lòng xác thực địa chỉ email để sử dụng email này khi đặt sân và nhận thông báo.</p>
            <p style="margin:28px 0;">
                <a href="<?php echo e($verificationUrl); ?>"
                   style="display:inline-block;background:#198754;color:#fff;text-decoration:none;font-weight:600;padding:12px 20px;border-radius:8px;">
                    Xác thực email
                </a>
            </p>
            <p style="font-size:13px;color:#6b7280;">Liên kết có hiệu lực trong 24 giờ và chỉ dùng một lần. Nếu bạn không yêu cầu xác thực, hãy bỏ qua email này.</p>
            <p style="font-size:12px;color:#6b7280;word-break:break-all;"><?php echo e($verificationUrl); ?></p>
        </div>
        <div style="background:#f8fafc;border-radius:0 0 12px 12px;padding:16px 24px;font-size:12px;color:#6b7280;text-align:center;">
            Email tự động từ <?php echo e($siteName); ?>.
        </div>
    </div>
</body>
</html>
