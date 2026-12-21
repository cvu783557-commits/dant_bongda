@extends('layouts.admin')
@section('title', 'Sân đang hoạt động')
@section('content')

<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h3 class="fw-bold mb-0">Sân đang hoạt động</h3>
        <small class="text-muted">
            Cập nhật lúc <?php echo date('H:i:s'); ?> ngày <?php echo formatDate($date); ?>
        </small>
    </div>
    <div class="d-flex align-items-center gap-2">
        <div class="form-check form-switch mb-0">
            <input class="form-check-input" type="checkbox" id="autoRefresh">
            <label class="form-check-label small text-muted" for="autoRefresh">Tự động làm mới (30s)</label>
        </div>
        <button type="button" class="btn btn-outline-success" onclick="location.reload()">⟳ Làm mới</button>
        <a href="<?php echo route('admin/pitches'); ?>" class="btn btn-success">Quản lý sân</a>
    </div>
</div>

<?php if ($success): ?>
    <div class="alert alert-success" role="alert"><?php echo $success; ?></div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert alert-danger" role="alert"><?php echo $error; ?></div>
<?php endif; ?>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-lg-3">
        <div class="card border-0 shadow-sm bg-success text-white h-100">
            <div class="card-body">
                <div class="small opacity-75">Sân hoạt động</div>
                <div class="display-6 fw-bold mt-1"><?php echo (int)$totalPitches; ?></div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-lg-3">
        <div class="card border-0 shadow-sm bg-secondary text-white h-100">
            <div class="card-body">
                <div class="small opacity-75">Tổng sân con</div>
                <div class="display-6 fw-bold mt-1"><?php echo (int)$totalCourts; ?></div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-lg-3">
        <div class="card border-0 shadow-sm bg-danger text-white h-100">
            <div class="card-body">
                <div class="small opacity-75">Đang sử dụng</div>
                <div class="display-6 fw-bold mt-1"><?php echo (int)$busyCourts; ?></div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-lg-3">
        <div class="card border-0 shadow-sm bg-primary text-white h-100">
            <div class="card-body">
                <div class="small opacity-75">Đang trống</div>
                <div class="display-6 fw-bold mt-1"><?php echo (int)$freeCourts; ?></div>
            </div>
        </div>
    </div>
</div>

<?php if (count($board) === 0): ?>
    <div class="alert alert-info">Hiện chưa có sân nào đang hoạt động.</div>
<?php else: ?>
    <div class="row g-4">
        <?php foreach ($board as $item): ?>
            <?php $p = $item['pitch']; ?>
            <div class="col-12 col-xl-6">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-transparent d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <div class="d-flex align-items-center gap-3">
                            <img src="<?php echo $p['image'] ? (str_starts_with($p['image'], 'http') ? $p['image'] : file_url($p['image'])) : 'https://coresg-normal.trae.ai/api/ide/v1/text_to_image?prompt=Football%20field%20green%20grass%20aerial&image_size=square'; ?>"
                                 class="rounded" style="width:64px;height:44px;object-fit:cover;" alt="img">
                            <div>
                                <div class="fw-bold"><?php echo e($p['name']); ?></div>
                                <small class="text-muted">
                                    Sân <?php echo (int)$p['type']; ?> người ·
                                    <?php echo formatTime($p['opening_time']); ?>-<?php echo formatTime($p['closing_time']); ?>
                                </small>
                            </div>
                        </div>
                        <div class="text-end">
                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle"><?php echo (int)$item['busy_count']; ?> đang đá</span>
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle"><?php echo (int)$item['free_count']; ?> trống</span>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <?php foreach ($item['courts'] as $court): ?>
                                <div class="col-12 col-sm-6">
                                    <div class="border rounded p-3 h-100 <?php echo $court['busy'] ? 'border-danger-subtle bg-danger-subtle bg-opacity-10' : 'border-success-subtle bg-success-subtle bg-opacity-10'; ?>">
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <span class="fw-semibold">Sân <?php echo (int)$court['number']; ?></span>
                                            <?php if ($court['busy']): ?>
                                                <?php if ($court['expired']): ?>
                                                    <span class="badge bg-warning text-dark">Hết giờ thuê</span>
                                                <?php else: ?>
                                                    <span class="badge bg-danger">Đang sử dụng</span>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <span class="badge bg-success">Trống</span>
                                            <?php endif; ?>
                                        </div>

                                        <?php if ($court['busy']): ?>
                                            <?php $b = $court['booking']; ?>
                                            <div class="small">
                                                <div class="fw-semibold text-truncate"><?php echo e($b['customer_name'] ?: 'Khách lẻ'); ?></div>
                                                <?php if (!empty($b['customer_phone'])): ?>
                                                    <div class="text-muted"><?php echo e($b['customer_phone']); ?></div>
                                                <?php endif; ?>
                                                <div class="text-muted">
                                                    <?php echo formatTime($b['start_time']); ?> - <?php echo formatTime($b['end_time']); ?>
                                                </div>
                                                <div class="mt-2 d-flex gap-1 flex-wrap">
                                                    <?php echo bookingStatusBadge($b['status']); ?>
                                                    <?php echo paymentStatusBadge($b['payment_status']); ?>
                                                </div>
                                                <a href="<?php echo route('admin/bookings/' . $b['id']); ?>" class="btn btn-sm btn-outline-danger mt-2 w-100">Xem đơn</a>
                                                <?php if ($b['status'] === 'in_progress'): ?>
                                                    <?php $modalId = 'extendModal-' . (int)$b['id']; ?>
                                                    <?php if (!empty($court['extension_quote']['success'])): ?>
                                                        <button type="button"
                                                                class="btn btn-sm btn-warning w-100 mt-2"
                                                                data-bs-toggle="modal"
                                                                data-bs-target="#<?php echo $modalId; ?>">
                                                            Thêm giờ · <?php echo formatMoney($court['extension_quote']['amount']); ?>
                                                        </button>
                                                    <?php else: ?>
                                                        <button type="button"
                                                                class="btn btn-sm btn-warning w-100 mt-2"
                                                                data-bs-toggle="modal"
                                                                data-bs-target="#<?php echo $modalId; ?>">
                                                            Thêm giờ
                                                        </button>
                                                    <?php endif; ?>
                                                    <?php if (empty($court['extension_quote']['success'])): ?>
                                                        <div class="alert alert-warning small mt-2 mb-0 py-2">
                                                            <?php
                                                            $extensionError = $court['extension_quote']['error'] ?? '';
                                                            if (str_contains($extensionError, 'đã có lịch')) {
                                                                echo 'Khung giờ tiếp theo đã có khách đặt.';
                                                            } elseif (str_contains($extensionError, 'giờ hoạt động')) {
                                                                echo 'Đã hết giờ hoạt động của sân.';
                                                            } elseif (str_contains($extensionError, 'bị khóa')) {
                                                                echo 'Khung giờ tiếp theo đang bị khóa.';
                                                            } else {
                                                                echo 'Khung giờ tiếp theo hiện không khả dụng.';
                                                            }
                                                            ?>
                                                        </div>
                                                    <?php endif; ?>
                                                    <div class="modal fade" id="<?php echo $modalId; ?>" tabindex="-1" aria-hidden="true">
                                                        <div class="modal-dialog modal-dialog-centered modal-lg">
                                                            <div class="modal-content">
                                                                <div class="modal-header">
                                                                    <h5 class="modal-title">Thêm thời gian cho khách</h5>
                                                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
                                                                </div>
                                                                <div class="modal-body">
                                                                    <div class="mb-3">
                                                                        <div class="fw-semibold"><?php echo e($b['customer_name'] ?: 'Khách lẻ'); ?></div>
                                                                        <div class="small text-muted">
                                                                            Đang ở <?php echo e($p['name']); ?> - Sân <?php echo (int)$court['number']; ?>
                                                                            · <?php echo formatTime($b['start_time']); ?>-<?php echo formatTime($b['end_time']); ?>
                                                                        </div>
                                                                    </div>

                                                                    <div class="mb-3">
                                                                        <label class="form-label fw-semibold" for="minutes-<?php echo $modalId; ?>">Thêm giờ</label>
                                                                        <select class="form-select extension-minutes" id="minutes-<?php echo $modalId; ?>">
                                                                            <option value="30">30 phút</option>
                                                                            <option value="60" selected>1 tiếng (60 phút)</option>
                                                                            <option value="90">1 tiếng 30 phút</option>
                                                                            <option value="120">2 tiếng (120 phút)</option>
                                                                        </select>
                                                                        <div class="mt-2 small fw-semibold text-success extension-price"
                                                                             data-quotes='<?php echo htmlspecialchars(json_encode($court['extension_quotes'] ?? [], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8'); ?>'
                                                                             data-transfer-quotes='<?php echo htmlspecialchars(json_encode($court['transfer_extension_quotes'] ?? [], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8'); ?>'>
                                                                            <?php
                                                                            $defaultQuote = $court['extension_quotes'][60] ?? null;
                                                                            if ($defaultQuote && !empty($defaultQuote['success'])) {
                                                                                echo 'Chi phí gia hạn: ' . formatMoney($defaultQuote['amount']);
                                                                            }
                                                                            ?>
                                                                        </div>
                                                                    </div>
                                                                    <?php
                                                                    $defaultSameCourtQuote = $court['extension_quotes'][60] ?? null;
                                                                    $sameCourtAvailable = $defaultSameCourtQuote && !empty($defaultSameCourtQuote['success']);
                                                                    ?>
                                                                    <div class="border-top pt-3 mb-3">
                                                                        <div class="fw-semibold mb-2">Gia hạn tại sân hiện tại</div>
                                                                        <form method="POST"
                                                                              action="<?php echo route('admin/bookings/' . (int)$b['id'] . '/extend'); ?>"
                                                                              class="same-court-extension-form <?php echo $sameCourtAvailable ? '' : 'd-none'; ?>">
                                                                            <input type="hidden" name="_csrf_token" value="<?php echo e(csrfToken()); ?>">
                                                                            <input type="hidden" name="minutes" value="60" class="extension-minutes-value">
                                                                            <button type="submit"
                                                                                    class="btn btn-success w-100 extension-same-court-btn"
                                                                                    <?php echo $sameCourtAvailable ? '' : 'disabled'; ?>>
                                                                                Giữ sân này và thêm thời gian đã chọn
                                                                            </button>
                                                                        </form>
                                                                        <div class="small text-muted same-court-unavailable <?php echo $sameCourtAvailable ? 'd-none' : ''; ?>">
                                                                            Ca kế tiếp tại sân này không khả dụng; có thể chọn sân cùng loại bên dưới.
                                                                        </div>
                                                                    </div>
                                                                    <div class="border-top pt-3 transfer-extension-section <?php echo $sameCourtAvailable ? 'd-none' : ''; ?>">
                                                                        <div class="fw-semibold mb-2">Chuyển sang sân trống cùng loại (<?php echo (int)$p['type']; ?> người)</div>
                                                                        <?php
                                                                        $options = $transferOptionsByType[(int)$p['type']] ?? [];
                                                                        $filteredOptions = array_filter($options, static function ($option) use ($p, $court) {
                                                                            return !((int)$option['pitch_id'] === (int)$p['id']
                                                                                && (int)$option['court_number'] === (int)$court['number']);
                                                                        });
                                                                        ?>
                                                                        <?php if (count($filteredOptions)): ?>
                                                                            <form method="POST"
                                                                                  action="<?php echo route('admin/bookings/' . (int)$b['id'] . '/transfer-and-extend'); ?>"
                                                                                  class="transfer-confirm-form">
                                                                                <input type="hidden" name="_csrf_token" value="<?php echo e(csrfToken()); ?>">
                                                                                <input type="hidden" name="minutes" value="60" class="extension-minutes-value">
                                                                                <div class="row g-2">
                                                                                <?php foreach ($filteredOptions as $option): ?>
                                                                                    <?php $targetKey = (int)$option['pitch_id'] . ':' . (int)$option['court_number']; ?>
                                                                                    <div class="col-12 col-md-6 transfer-choice"
                                                                                         data-target="<?php echo $targetKey; ?>"
                                                                                         data-quotes='<?php echo htmlspecialchars(json_encode($court['transfer_extension_quotes'][$targetKey] ?? [], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8'); ?>'>
                                                                                        <label class="btn btn-outline-primary w-100 text-start transfer-option">
                                                                                            <input type="radio"
                                                                                                   class="form-check-input me-2 transfer-radio"
                                                                                                   name="target-<?php echo (int)$b['id']; ?>"
                                                                                                   value="<?php echo $targetKey; ?>">
                                                                                            <span>
                                                                                                <span class="fw-semibold"><?php echo e($option['pitch_name']); ?></span>
                                                                                                <span class="d-block small">Sân <?php echo (int)$option['court_number']; ?> · Chuyển + thêm thời gian đã chọn</span>
                                                                                            </span>
                                                                                        </label>
                                                                                    </div>
                                                                                <?php endforeach; ?>
                                                                                <div class="col-12 small text-muted d-none transfer-no-options">
                                                                                    Không có sân trống trong khoảng thời gian đã chọn.
                                                                                </div>
                                                                                </div>
                                                                                <input type="hidden" name="pitch_id" value="">
                                                                                <input type="hidden" name="court_number" value="">
                                                                                <button type="submit" class="btn btn-primary w-100 mt-3 transfer-confirm-btn" disabled>
                                                                                    Xác nhận chuyển sân và thêm thời gian đã chọn
                                                                                </button>
                                                                            </form>
                                                                        <?php else: ?>
                                                                            <div class="alert alert-secondary mb-0">Hiện không còn sân trống cùng loại.</div>
                                                                        <?php endif; ?>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        <?php elseif (!empty($court['upcoming'])): ?>
                                            <?php $u = $court['upcoming']; ?>
                                            <div class="small text-muted">
                                                Ca kế tiếp: <span class="fw-semibold text-dark"><?php echo formatTime($u['start_time']); ?> - <?php echo formatTime($u['end_time']); ?></span><br>
                                                <?php echo e($u['customer_name'] ?: 'Khách lẻ'); ?>
                                            </div>
                                        <?php else: ?>
                                            <div class="small text-muted">Không còn ca đặt nào hôm nay.</div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<script>
    (function () {
        var toggle = document.getElementById('autoRefresh');
        if (!toggle) return;
        if (localStorage.getItem('pitchBoardAutoRefresh') === '1') {
            toggle.checked = true;
        }
        var timer = null;
        function schedule() {
            if (timer) clearInterval(timer);
            if (toggle.checked) {
                timer = setInterval(function () { location.reload(); }, 30000);
            }
        }
        toggle.addEventListener('change', function () {
            localStorage.setItem('pitchBoardAutoRefresh', toggle.checked ? '1' : '0');
            schedule();
        });
        schedule();

        document.querySelectorAll('.transfer-confirm-form').forEach(function (form) {
            var pitchInput = form.querySelector('[name="pitch_id"]');
            var courtInput = form.querySelector('[name="court_number"]');
            var confirmButton = form.querySelector('.transfer-confirm-btn');

            form.querySelectorAll('.transfer-radio').forEach(function (radio) {
                radio.addEventListener('change', function () {
                    var target = this.value.split(':');
                    pitchInput.value = target[0] || '';
                    courtInput.value = target[1] || '';
                    confirmButton.disabled = false;
                });
            });
        });

        document.querySelectorAll('.modal').forEach(function (modal) {
            var select = modal.querySelector('.extension-minutes');
            var price = modal.querySelector('.extension-price');
            if (!select || !price) return;
            function updateTransferChoices() {
                var choices = modal.querySelectorAll('.transfer-choice');
                var emptyMessage = modal.querySelector('.transfer-no-options');
                var hasAvailableChoice = false;
                choices.forEach(function (choice) {
                    var targetQuotes = {};
                    try {
                        targetQuotes = JSON.parse(choice.dataset.quotes || '{}');
                    } catch (error) {
                        targetQuotes = {};
                    }
                    var quote = targetQuotes[select.value];
                    var available = Boolean(quote && quote.success);
                    var radio = choice.querySelector('.transfer-radio');
                    choice.classList.toggle('d-none', !available);
                    radio.disabled = !available;
                    if (!available && radio.checked) {
                        radio.checked = false;
                        var form = choice.closest('.transfer-confirm-form');
                        form.querySelector('[name="pitch_id"]').value = '';
                        form.querySelector('[name="court_number"]').value = '';
                        form.querySelector('.transfer-confirm-btn').disabled = true;
                    }
                    hasAvailableChoice = hasAvailableChoice || available;
                });
                if (emptyMessage) {
                    emptyMessage.classList.toggle('d-none', hasAvailableChoice);
                }
            }
            function updatePrice() {
                var baseQuotes = {};
                var transferQuotes = {};
                try {
                    baseQuotes = JSON.parse(price.dataset.quotes || '{}');
                    transferQuotes = JSON.parse(price.dataset.transferQuotes || '{}');
                } catch (error) {
                    baseQuotes = {};
                    transferQuotes = {};
                }

                updateTransferChoices();
                var baseQuote = baseQuotes[select.value];
                var sameCourtAvailable = Boolean(baseQuote && baseQuote.success);
                var sameCourtForm = modal.querySelector('.same-court-extension-form');
                var sameCourtButton = modal.querySelector('.extension-same-court-btn');
                var sameCourtUnavailable = modal.querySelector('.same-court-unavailable');
                var transferSection = modal.querySelector('.transfer-extension-section');
                if (sameCourtForm) {
                    sameCourtForm.classList.toggle('d-none', !sameCourtAvailable);
                }
                if (sameCourtButton) {
                    sameCourtButton.disabled = !sameCourtAvailable;
                }
                if (sameCourtUnavailable) {
                    sameCourtUnavailable.classList.toggle('d-none', sameCourtAvailable);
                }
                if (transferSection) {
                    transferSection.classList.toggle('d-none', sameCourtAvailable);
                }
                if (sameCourtAvailable) {
                    modal.querySelectorAll('.transfer-radio:checked').forEach(function (radio) {
                        radio.checked = false;
                    });
                    var transferForm = modal.querySelector('.transfer-confirm-form');
                    if (transferForm) {
                        transferForm.querySelector('[name="pitch_id"]').value = '';
                        transferForm.querySelector('[name="court_number"]').value = '';
                        transferForm.querySelector('.transfer-confirm-btn').disabled = true;
                    }
                }
                var selectedTarget = modal.querySelector('.transfer-radio:checked');
                var quotes = selectedTarget
                    ? (transferQuotes[selectedTarget.value] || {})
                    : baseQuotes;
                var quote = quotes[select.value];
                if (quote && quote.success) {
                    var amount = new Intl.NumberFormat('vi-VN').format(Number(quote.amount || 0));
                    price.className = 'mt-2 small fw-semibold text-success extension-price';
                    price.textContent = 'Chi phí gia hạn: ' + amount + ' đ';
                } else {
                    price.className = 'd-none extension-price';
                    price.textContent = '';
                }
                modal.querySelectorAll('.extension-minutes-value').forEach(function (input) {
                    input.value = select.value;
                });
            }
            select.addEventListener('change', updatePrice);
            modal.querySelectorAll('.transfer-radio').forEach(function (radio) {
                radio.addEventListener('change', updatePrice);
            });
            updatePrice();
        });
    })();
</script>

@endsection
