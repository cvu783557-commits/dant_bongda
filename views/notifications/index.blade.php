<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Thông báo</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?php echo route('site-theme'); ?>" rel="stylesheet">
</head>
<body class="bg-light">
@include('partials.public-nav', ['activeNav' => 'notifications'])
<main class="container py-4 py-md-5">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h1 class="h2 fw-bold mb-1">Thông báo<?php if ($unreadCount > 0): ?> <span class="badge text-bg-danger"><?php echo (int)$unreadCount; ?> mới</span><?php endif; ?></h1>
            <p class="text-secondary mb-0">Cập nhật về thanh toán, đơn đặt sân và yêu cầu hủy.</p>
        </div>
        <?php if ($unreadCount > 0): ?>
            <form method="post" action="<?php echo route('notifications/read-all'); ?>">
                <input type="hidden" name="_csrf_token" value="<?php echo e(csrfToken()); ?>">
                <button type="submit" class="btn btn-outline-success">Đánh dấu tất cả đã đọc</button>
            </form>
        <?php endif; ?>
    </div>
    <?php if ($success): ?><div class="alert alert-success" role="alert"><?php echo e($success); ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger" role="alert"><?php echo e($error); ?></div><?php endif; ?>
    <?php if (!$notifications): ?>
        <div class="card border-0 shadow-sm"><div class="card-body p-5 text-center">
            <h2 class="h5 fw-bold">Chưa có thông báo</h2>
            <p class="text-secondary mb-0">Thông báo về đơn đặt sân sẽ xuất hiện tại đây.</p>
        </div></div>
    <?php else: ?>
        <div class="d-grid gap-3">
            <?php foreach ($notifications as $notification): ?>
                <article class="card border-0 shadow-sm <?php echo empty($notification['is_read']) ? 'border-start border-4 border-success' : ''; ?>">
                    <div class="card-body d-flex flex-wrap justify-content-between align-items-start gap-3">
                        <div>
                            <div class="d-flex align-items-center gap-2">
                                <h2 class="h6 fw-bold mb-1"><?php echo e($notification['title']); ?></h2>
                                <?php if (empty($notification['is_read'])): ?><span class="badge text-bg-success">Mới</span><?php endif; ?>
                            </div>
                            <p class="mb-1"><?php echo e($notification['message']); ?></p>
                            <time class="small text-secondary"><?php echo e($notification['created_at']); ?></time>
                            <?php if (!empty($notification['checkin_token'])): ?>
                                <div class="mt-3 p-3 border border-success-subtle rounded bg-success-subtle text-center" style="max-width:360px;">
                                    <div class="fw-bold text-success mb-2">QR check-in đơn đặt sân</div>
                                    <div class="notification-checkin-qr d-flex justify-content-center"
                                         data-checkin-payload="<?php echo e($notification['checkin_payload']); ?>"></div>
                                    <div class="small text-secondary mt-2">
                                        Khi đến sân, nhân viên quét mã này để check-in.
                                    </div>
                                    <div class="small mt-2">
                                        Không quét được? Nhập mã này vào ô check-in:
                                        <code class="d-block user-select-all text-break"><?php echo e($notification['checkin_token']); ?></code>
                                    </div>
                                </div>
                            <?php endif; ?>
                            <div><a href="<?php echo e($notification['url']); ?>" class="small">Xem đơn đặt sân</a></div>
                        </div>
                        <div class="d-flex flex-wrap gap-2">
                            <?php if (empty($notification['is_read'])): ?>
                                <form method="post" action="<?php echo route('notifications/' . (int)$notification['id'] . '/read'); ?>">
                                    <input type="hidden" name="_csrf_token" value="<?php echo e(csrfToken()); ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-secondary">Đánh dấu đã đọc</button>
                                </form>
                            <?php endif; ?>
                            <form method="post"
                                  action="<?php echo route('notifications/' . (int)$notification['id'] . '/delete'); ?>"
                                  onsubmit="return confirm('Bạn có chắc muốn xóa thông báo này?');">
                                <input type="hidden" name="_csrf_token" value="<?php echo e(csrfToken()); ?>">
                                <button type="submit" class="btn btn-sm btn-outline-danger" aria-label="Xóa thông báo">
                                    <span aria-hidden="true">🗑</span> Xóa
                                </button>
                            </form>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
document.querySelectorAll('.notification-checkin-qr').forEach(function (element) {
    if (typeof QRCode === 'undefined') {
        element.textContent = 'Không tải được mã QR.';
        return;
    }
    new QRCode(element, {
        text: element.dataset.checkinPayload,
        width: 320,
        height: 320,
        correctLevel: QRCode.CorrectLevel.M
    });
});
</script>
<script src="<?php echo route('site-sync'); ?>" defer></script>
</body>
</html>
