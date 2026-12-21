@extends('layouts.admin')
@section('title', 'Check-in khách')
@section('content')

<style>
.checkin-page {
    --checkin-green: #176b43;
    --checkin-green-dark: #105735;
    --checkin-mint: #eef7f1;
    --checkin-border: #dfe7e2;
}
.checkin-page .checkin-heading {
    display: flex;
    align-items: center;
    gap: 12px;
}
.checkin-page .checkin-heading-icon {
    width: 48px;
    height: 48px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex: 0 0 48px;
    border-radius: 14px;
    color: #fff;
    background: linear-gradient(145deg, #4ac782, #176b43);
    box-shadow: 0 8px 18px rgba(23,107,67,.18);
    font-size: 1.35rem;
}
.checkin-page .checkin-heading h3 {
    font-size: 1.75rem;
    letter-spacing: -.02em;
}
.checkin-page .checkin-heading p {
    color: #718078;
}
.checkin-page .checkin-calendar-btn {
    min-height: 44px;
    border-radius: 8px;
    padding: .65rem 1rem;
    background: #fff;
    border-width: 1.5px;
}
.checkin-page .checkin-info {
    border: 0;
    border-left: 4px solid #72b4db;
    border-radius: 8px;
    background: #edf7fc;
    color: #31566e;
    box-shadow: 0 5px 16px rgba(50,92,118,.05);
}
.checkin-page .checkin-card {
    border: 1px solid var(--checkin-border) !important;
    border-radius: 12px;
    box-shadow: 0 8px 24px rgba(31,50,40,.07) !important;
}
.checkin-page .checkin-card .card-header {
    border-bottom: 1px solid var(--checkin-border);
}
.checkin-page .checkin-card .card-header h4 {
    color: #1d3327;
}
.checkin-page .checkin-search .form-control,
.checkin-page .checkin-search .btn {
    min-height: 46px;
}
.checkin-page .checkin-search .form-control {
    border-radius: 8px;
}
.checkin-page .checkin-search .btn {
    border-radius: 8px;
    padding-inline: 1.1rem;
}
.checkin-page .qr-card {
    overflow: hidden;
}
.checkin-page .qr-card .card-body {
    background:
        radial-gradient(circle at 100% 0, rgba(216,241,225,.7), transparent 220px),
        #fff;
}
.checkin-page .qr-actions .btn {
    min-height: 44px;
    border-radius: 8px;
    font-weight: 700;
}
.checkin-page .qr-actions label {
    margin-bottom: 0;
    cursor: pointer;
}
.checkin-page #qrScannerReader {
    min-height: 240px;
    overflow: hidden;
    background: #eff4f1;
    border: 2px solid #a4cbb2 !important;
    border-radius: 12px !important;
}
.checkin-page .qr-submit-row .form-control {
    min-height: 48px;
    border-radius: 8px;
    font-family: Consolas, "Courier New", monospace;
    letter-spacing: .03em;
}
.checkin-page .qr-submit-row .btn {
    min-height: 48px;
    border-radius: 8px;
    padding-inline: 1.1rem;
}
.checkin-page .checkin-table {
    border-radius: 0 0 12px 12px;
}
.checkin-page .checkin-table thead th {
    border-bottom-width: 1px;
    color: #53635a;
    font-size: .78rem;
    letter-spacing: .025em;
    text-transform: uppercase;
    background: #f6f8f7;
}
.checkin-page .checkin-table tbody tr {
    transition: background .15s ease;
}
.checkin-page .checkin-table tbody tr:hover {
    background: #f7faf8;
}
.checkin-page .checkin-table td {
    padding-top: .9rem;
    padding-bottom: .9rem;
}
.checkin-page .checkin-table .btn {
    border-radius: 7px;
}
.checkin-page .checkin-table .badge {
    border-radius: 999px;
    padding: .45rem .65rem;
}
@media (max-width: 767.98px) {
    .checkin-page .checkin-heading-icon {
        width: 42px;
        height: 42px;
        flex-basis: 42px;
    }
    .checkin-page .checkin-heading h3 {
        font-size: 1.45rem;
    }
    .checkin-page .checkin-calendar-btn {
        width: 100%;
    }
    .checkin-page .checkin-search .btn {
        flex: 1;
    }
}
</style>

<main class="checkin-page">
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div class="checkin-heading">
        <span class="checkin-heading-icon" aria-hidden="true">✓</span>
        <div>
            <h3 class="fw-bold mb-1">Check-in khách</h3>
            <p class="mb-0">Tra cứu đơn đã xác nhận và đánh dấu khách đã đến sân.</p>
        </div>
    </div>
    <a href="<?php echo route('admin/bookings/calendar') . '?date=' . urlencode($date); ?>" class="btn btn-outline-success checkin-calendar-btn">
        📅 Xem lịch sân
    </a>
</div>

<?php if ($success): ?><div class="alert alert-success" role="alert"><?php echo e($success); ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-danger" role="alert"><?php echo e($error); ?></div><?php endif; ?>

<div class="alert alert-info checkin-info">
    Có thể quét QR của đơn ngày khác để xem thông tin, nhưng chỉ check-in được vào đúng ngày đặt sân.
    Check-in mở từ <strong>20 phút trước giờ bắt đầu</strong>; quét sớm hơn sẽ bị từ chối. Khi check-in thành công, trạng thái đơn chuyển sang
    <strong>Đang sử dụng</strong>.
</div>

<div class="card border-0 shadow-sm mb-4 checkin-card checkin-search">
    <div class="card-body">
        <form method="get" action="<?php echo route('admin/check-in'); ?>" class="row g-3 align-items-end">
            <div class="col-md-3">
                <label for="checkinDate" class="form-label">Ngày đặt sân</label>
                <input type="date" id="checkinDate" name="date" class="form-control" value="<?php echo e($date); ?>">
            </div>
            <div class="col-md-6">
                <label for="checkinQuery" class="form-label">Tìm đơn / khách hàng</label>
                <input type="search" id="checkinQuery" name="q" class="form-control"
                       placeholder="Mã đơn, tên hoặc số điện thoại"
                       value="<?php echo e($query); ?>">
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-success">Tìm kiếm</button>
                <a href="<?php echo route('admin/check-in'); ?>" class="btn btn-outline-secondary">Hôm nay</a>
            </div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm mb-4 checkin-card qr-card">
    <div class="card-header bg-white py-3">
        <h4 class="h5 fw-bold mb-0">Quét mã QR của khách</h4>
    </div>
    <div class="card-body">
        <p class="text-muted">Cho phép camera truy cập, hướng vào mã QR khách đưa. Nếu thiết bị quét QR như bàn phím, có thể quét vào ô nhập mã.</p>
        <div class="d-flex flex-wrap gap-2 mb-3 qr-actions">
            <button type="button" class="btn btn-outline-success" id="startQrScanner">Bật camera quét QR</button>
            <button type="button" class="btn btn-outline-secondary d-none" id="stopQrScanner">Tắt camera</button>
            <label class="btn btn-outline-primary" for="qrImageInput">Chọn ảnh QR</label>
            <input type="file" id="qrImageInput" accept="image/*" capture="environment" class="d-none">
        </div>
        <div class="mb-3 d-none" id="cameraPickerWrap">
            <label for="cameraPicker" class="form-label">Chọn camera</label>
            <select id="cameraPicker" class="form-select" style="max-width:480px;"></select>
        </div>
        <div id="qrScannerReader" class="d-none mx-auto mb-3 rounded border" style="max-width:480px;"></div>
        <form method="post" action="<?php echo route('admin/check-in/scan'); ?>" class="row g-2 qr-submit-row">
            <input type="hidden" name="_csrf_token" value="<?php echo e(csrfToken()); ?>">
            <div class="col-md-8">
                <label for="checkinTokenInput" class="form-label">Mã QR</label>
                <input type="text" id="checkinTokenInput" name="checkin_token" class="form-control"
                       pattern="[a-fA-F0-9]{64}" minlength="64" maxlength="64"
                       placeholder="Quét mã QR hoặc nhập mã 64 ký tự" autocomplete="off" required>
            </div>
            <div class="col-md-4 d-flex align-items-end">
                <button type="submit" class="btn btn-success">Tra cứu thông tin QR</button>
            </div>
        </form>
        <div class="alert d-none mt-2" id="qrScannerMessage" role="alert" aria-live="assertive"></div>
    </div>
</div>

<?php if ($date !== date('Y-m-d')): ?>
    <div class="alert alert-warning">Chỉ xem được danh sách cho ngày khác; thao tác check-in chỉ mở cho đơn của hôm nay.</div>
<?php endif; ?>

<section class="card border-0 shadow-sm mb-4 checkin-card">
    <div class="card-header bg-white py-3">
        <h4 class="h5 fw-bold mb-0">Chờ check-in <span class="badge bg-primary"><?php echo count($confirmedBookings); ?></span></h4>
    </div>
    <?php if (!$confirmedBookings): ?>
        <div class="card-body text-muted">Không có đơn đã xác nhận phù hợp trong ngày này.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 checkin-table">
                <thead class="table-light">
                    <tr>
                        <th>Mã đơn</th>
                        <th>Khách hàng</th>
                        <th>Sân</th>
                        <th>Khung giờ</th>
                        <th>Thanh toán</th>
                        <th class="text-end">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($confirmedBookings as $booking): ?>
                        <tr>
                            <td class="fw-semibold">
                                <a href="<?php echo route('admin/bookings/' . (int)$booking['id']); ?>">
                                    <?php echo bookingCode($booking['id']); ?>
                                </a>
                            </td>
                            <td>
                                <div class="fw-semibold"><?php echo e($booking['customer_name']); ?></div>
                                <a class="small text-muted" href="tel:<?php echo e($booking['customer_phone']); ?>">
                                    <?php echo e($booking['customer_phone']); ?>
                                </a>
                            </td>
                            <td>
                                <?php echo e($booking['pitch_name']); ?>
                                <div class="small text-muted">Sân con <?php echo (int)($booking['court_number'] ?? 1); ?></div>
                            </td>
                            <td class="text-nowrap">
                                <?php echo formatTime($booking['start_time']); ?>–<?php echo formatTime($booking['end_time']); ?>
                            </td>
                            <td>
                                <?php echo paymentStatusBadge($booking['payment_status']); ?>
                                <div class="small text-muted"><?php echo e(formatMoney($booking['paid_amount'])); ?> đã thu</div>
                            </td>
                            <td class="text-end text-nowrap">
                                <a href="<?php echo route('admin/bookings/' . (int)$booking['id']); ?>"
                                   class="btn btn-sm btn-outline-secondary">Chi tiết</a>
                                <?php if (!empty($canConfirm) && $date === date('Y-m-d')): ?>
                                    <?php
                                        $checkInStart = strtotime($date . ' ' . $booking['start_time']) - 20 * 60;
                                        $checkInEnd = strtotime($date . ' ' . $booking['end_time']);
                                        $canCheckInNow = time() >= $checkInStart && time() <= $checkInEnd;
                                        $openTime = date('H:i', $checkInStart);
                                    ?>
                                    <?php if ($canCheckInNow): ?>
                                        <a href="<?php echo route('admin/check-in/' . (int)$booking['id']); ?>"
                                           class="btn btn-sm btn-success">✅ Đối chiếu / Check-in</a>
                                    <?php else: ?>
                                        <button type="button" class="btn btn-sm btn-secondary"
                                                disabled
                                                title="<?php echo time() < $checkInStart ? 'Chỉ được check-in từ ' . $openTime : 'Đã quá thời gian check-in'; ?>">
                                            ⏳ Chưa mở check-in
                                        </button>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<section class="card border-0 shadow-sm checkin-card">
    <div class="card-header bg-white py-3">
        <h4 class="h5 fw-bold mb-0">Đã check-in <span class="badge bg-info text-dark"><?php echo count($checkedInBookings); ?></span></h4>
    </div>
    <?php if (!$checkedInBookings): ?>
        <div class="card-body text-muted">Chưa có đơn nào được check-in trong ngày này.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 checkin-table">
                <thead class="table-light">
                    <tr>
                        <th>Mã đơn</th>
                        <th>Khách hàng</th>
                        <th>Sân</th>
                        <th>Khung giờ</th>
                        <th>Trạng thái</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($checkedInBookings as $booking): ?>
                        <tr>
                            <td class="fw-semibold">
                                <a href="<?php echo route('admin/bookings/' . (int)$booking['id']); ?>">
                                    <?php echo bookingCode($booking['id']); ?>
                                </a>
                            </td>
                            <td>
                                <div class="fw-semibold"><?php echo e($booking['customer_name']); ?></div>
                                <small class="text-muted"><?php echo e($booking['customer_phone']); ?></small>
                            </td>
                            <td><?php echo e($booking['pitch_name']); ?> · Sân <?php echo (int)($booking['court_number'] ?? 1); ?></td>
                            <td class="text-nowrap"><?php echo formatTime($booking['start_time']); ?>–<?php echo formatTime($booking['end_time']); ?></td>
                            <td><?php echo bookingStatusBadge($booking['status']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<script src="<?php echo route('assets/vendor/html5-qrcode.min.js'); ?>"></script>
<script>
(function () {
    if (window.location.protocol === 'http:' && window.location.hostname !== 'localhost') {
        window.location.replace('https://' + window.location.host + window.location.pathname + window.location.search + window.location.hash);
        return;
    }

    const startButton = document.getElementById('startQrScanner');
    const stopButton = document.getElementById('stopQrScanner');
    const reader = document.getElementById('qrScannerReader');
    const cameraPickerWrap = document.getElementById('cameraPickerWrap');
    const cameraPicker = document.getElementById('cameraPicker');
    const imageInput = document.getElementById('qrImageInput');
    const input = document.getElementById('checkinTokenInput');
    const form = input.form;
    const message = document.getElementById('qrScannerMessage');
    let qrScanner = null;
    let submitted = false;
    let scanHintTimer = null;

    function setRunning(isRunning) {
        stopButton.classList.toggle('d-none', !isRunning);
        startButton.classList.toggle('d-none', isRunning);
    }

    function showMessage(text, type) {
        message.textContent = text;
        message.className = 'alert alert-' + type + ' mt-2';
    }

    function extractToken(rawText) {
        const value = String(rawText || '').trim();
        const prefixedToken = value.match(/^BALL247-CHECKIN:([a-f0-9]{64})$/i);
        if (prefixedToken) return prefixedToken[1].toLowerCase();
        return /^[a-fA-F0-9]{64}$/.test(value) ? value.toLowerCase() : '';
    }

    async function detectQrWithBrowser(file) {
        if (!('BarcodeDetector' in window) || !window.createImageBitmap) return null;

        let bitmap;
        try {
            const detector = new BarcodeDetector({ formats: ['qr_code'] });
            bitmap = await createImageBitmap(file);
            const codes = await detector.detect(bitmap);
            return codes.length ? codes[0].rawValue : null;
        } catch (error) {
            return null;
        } finally {
            if (bitmap) bitmap.close();
        }
    }

    async function upscaleQrImage(file) {
        const bitmap = await createImageBitmap(file);
        try {
            const scale = Math.max(1, Math.min(4, 1600 / Math.max(bitmap.width, bitmap.height)));
            const canvas = document.createElement('canvas');
            canvas.width = Math.max(1, Math.round(bitmap.width * scale));
            canvas.height = Math.max(1, Math.round(bitmap.height * scale));
            const context = canvas.getContext('2d');
            if (!context) throw new Error('Không thể xử lý ảnh QR.');
            context.imageSmoothingEnabled = false;
            context.drawImage(bitmap, 0, 0, canvas.width, canvas.height);

            const blob = await new Promise(function (resolve) {
                canvas.toBlob(resolve, 'image/png');
            });
            if (!blob) throw new Error('Không thể tạo ảnh QR để quét.');
            return new File([blob], 'checkin-qr.png', { type: 'image/png' });
        } finally {
            bitmap.close();
        }
    }

    async function scanQrImage(file) {
        const browserResult = await detectQrWithBrowser(file);
        if (browserResult) return browserResult;

        const scanner = new Html5Qrcode('qrScannerReader');
        try {
            try {
                return await scanner.scanFile(file, false);
            } catch (firstError) {
                const enlargedFile = await upscaleQrImage(file);
                return await scanner.scanFile(enlargedFile, false);
            }
        } finally {
            try { scanner.clear(); } catch (error) {}
        }
    }

    input.addEventListener('invalid', function () {
        input.setCustomValidity('Mã QR không đúng. Mã check-in phải gồm đúng 64 ký tự.');
    });
    input.addEventListener('input', function () {
        input.setCustomValidity('');
    });

    async function stopScanner() {
        if (scanHintTimer) {
            window.clearTimeout(scanHintTimer);
            scanHintTimer = null;
        }
        if (qrScanner) {
            try {
                if (qrScanner.isScanning) await qrScanner.stop();
            } catch (error) {}
            try { qrScanner.clear(); } catch (error) {}
            qrScanner = null;
        }
        reader.classList.add('d-none');
        setRunning(false);
    }

    function onQrSuccess(rawText) {
        if (submitted) return;
        const token = extractToken(rawText);
        if (!token) {
            submitted = true;
            showMessage('QR này không phải mã check-in Ball247. Hãy quét mã trong mục Lịch sử đặt sân của khách.', 'danger');
            stopScanner();
            return;
        }
        submitted = true;
        input.value = token;
        showMessage('Đã quét mã. Đang gửi yêu cầu check-in…', 'success');
        stopScanner();
        form.requestSubmit();
  }

    async function startWithCamera(cameraId) {
        if (!window.Html5Qrcode) {
            showMessage('Không tải được thư viện quét QR. Kiểm tra kết nối mạng rồi thử lại.', 'danger');
            return;
        }

        await stopScanner();
        submitted = false;
        qrScanner = new Html5Qrcode('qrScannerReader');
        reader.classList.remove('d-none');
        setRunning(true);
        showMessage('Đưa mã QR vào khung hình camera.', 'info');

        const cameraConfig = cameraId
            ? { deviceId: { exact: cameraId } }
            : { facingMode: 'environment' };

        try {
            await qrScanner.start(
                cameraConfig,
                { fps: 12, aspectRatio: 1.0 },
                onQrSuccess,
                function () {}
            );
            scanHintTimer = window.setTimeout(function () {
                if (!submitted && qrScanner && qrScanner.isScanning) {
                    showMessage('Chưa nhận diện được mã QR. Hãy đưa mã vào giữa khung hình, giữ máy ổn định và bảo đảm đủ sáng.', 'warning');
                }
            }, 8000);
        } catch (error) {
            await stopScanner();
            showMessage(window.isSecureContext
                ? 'Không thể bật camera. Hãy cấp quyền truy cập camera và chọn đúng camera.'
                : 'Camera chỉ hoạt động trên HTTPS hoặc localhost. Hãy truy cập bằng HTTPS/localhost.', 'danger');
        }
    }

    startButton.addEventListener('click', async function () {
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            showMessage('Trình duyệt không hỗ trợ truy cập camera. Hãy mở trang bằng HTTPS, dùng Chrome/Safari mới nhất hoặc quét ảnh QR.', 'danger');
            return;
        }

        try {
            const permissionStream = await navigator.mediaDevices.getUserMedia({ video: true, audio: false });
            permissionStream.getTracks().forEach(function (track) { track.stop(); });
            const devices = await Html5Qrcode.getCameras();
            if (!devices || !devices.length) {
                showMessage('Không tìm thấy camera trên thiết bị này.', 'danger');
                return;
            }

            cameraPicker.innerHTML = '';
            devices.forEach(function (device, index) {
                const option = document.createElement('option');
                option.value = device.id;
                option.textContent = device.label || ('Camera ' + (index + 1));
                cameraPicker.appendChild(option);
            });

            cameraPickerWrap.classList.remove('d-none');
            const backCamera = devices.find(function (device) {
                return /back|rear|sau|environment|camera 2/i.test(device.label);
            });
            cameraPicker.value = backCamera ? backCamera.id : devices[0].id;
            await startWithCamera(cameraPicker.value);
        } catch (error) {
            await stopScanner();
            showMessage('Không thể truy cập camera. Hãy cấp quyền trong trình duyệt, bấm “Chọn ảnh QR”, hoặc nhập mã thủ công.', 'danger');
        }
    });

    cameraPicker.addEventListener('change', function () {
        if (cameraPicker.value) startWithCamera(cameraPicker.value);
    });

    imageInput.addEventListener('change', async function () {
        if (!imageInput.files || !imageInput.files[0]) return;
        if (!window.Html5Qrcode) {
            showMessage('Không tải được thư viện quét QR.', 'danger');
            return;
        }

        submitted = false;
        try {
            const result = await scanQrImage(imageInput.files[0]);
            onQrSuccess(result);
        } catch (error) {
            showMessage('Không đọc được QR trong ảnh. Hãy cắt ảnh sát mã QR, chọn ảnh rõ nét hơn hoặc quét bằng camera.', 'danger');
        } finally {
            imageInput.value = '';
        }
    });

    stopButton.addEventListener('click', stopScanner);
    window.addEventListener('pagehide', stopScanner);
})();
</script>
</main>
@endsection
