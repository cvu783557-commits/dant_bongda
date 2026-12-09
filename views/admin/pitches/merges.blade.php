@extends('layouts.admin')
@section('title', 'Quản lý ghép sân')
@section('content')

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold mb-1">Quản lý ghép sân</h3>
        <div class="text-muted">Tạo lịch ghép trước hoặc xử lý yêu cầu sân 11 của khách.</div>
    </div>
</div>

<?php if ($success): ?>
    <div class="alert alert-success" role="alert"><?php echo e($success); ?></div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert alert-danger" role="alert"><?php echo e($error); ?></div>
<?php endif; ?>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white py-3">
        <h5 class="fw-bold mb-0">Tạo lịch ghép mới</h5>
    </div>
    <div class="card-body">
        <?php if (count($pitches) !== 2): ?>
            <div class="alert alert-info mb-0">Cần ít nhất hai sân 7 người đang hoạt động, cùng địa chỉ để tạo lịch ghép mặc định.</div>
        <?php else: ?>
            <form method="post" action="<?php echo route('admin/pitch-merges'); ?>" id="pitch-merge-form">
                <input type="hidden" name="_csrf_token" value="<?php echo e($csrfToken); ?>">
                <div class="mb-3">
                    <label class="form-label fw-semibold">Hai sân 7 người thành phần</label>
                    <div class="row g-2">
                        <?php foreach ($pitches as $pitch): ?>
                            <div class="col-md-6 col-xl-4">
                                <label class="border rounded p-3 d-flex gap-2 h-100">
                                    <input class="form-check-input merge-pitch-option mt-1" type="checkbox"
                                           name="pitch_ids[]" value="<?php echo (int)$pitch['id']; ?>:<?php echo (int)$pitch['court_number']; ?>"
                                           checked
                                           data-name="<?php echo e($pitch['name']); ?>"
                                           data-type="<?php echo (int)$pitch['type']; ?>"
                                           data-court-number="<?php echo (int)$pitch['court_number']; ?>"
                                           data-price="<?php echo (int)$pitch['price_per_hour']; ?>"
                                           data-field-count="<?php echo (int)$pitch['field_count']; ?>"
                                           data-address="<?php echo e(trim((string)$pitch['address'])); ?>">
                                    <span>
                                        <span class="fw-semibold d-block"><?php echo e($pitch['name']); ?></span>
                                        <span class="small text-muted">Sân <?php echo (int)$pitch['type']; ?> người · <?php echo formatMoney($pitch['price_per_hour']); ?>/giờ</span>
                                        <span class="small text-muted d-block"><?php echo e($pitch['address']); ?></span>
                                    </span>
                                </label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div id="pitch-merge-status" class="form-text mt-2" aria-live="polite">Mặc định ghép hai sân 7 người cùng địa chỉ; lịch trống sẽ được kiểm tra khi tạo.</div>
                </div>
                <div class="row g-3">
                    <div class="col-md-6 col-xl-2">
                        <label class="form-label fw-semibold" for="merge-name">Tên sân ghép</label>
                        <input class="form-control" id="merge-name" name="name" maxlength="100" required value="Sân ghép">
                    </div>
                    <div class="col-md-6 col-xl-2">
                        <label class="form-label fw-semibold" for="merge-type">Loại sân ghép</label>
                        <select class="form-select" id="merge-type" name="merged_type" required>
                            <option value="sum">Cộng sức chứa</option>
                            <option value="11" selected>Thành sân 11 người</option>
                        </select>
                        <div class="form-text">Sân 11 cần đúng 2 sân.</div>
                    </div>
                    <div class="col-md-6 col-xl-2">
                        <label class="form-label fw-semibold" for="merge-date">Ngày ghép</label>
                        <input class="form-control" id="merge-date" type="date" name="merge_date"
                               min="<?php echo date('Y-m-d'); ?>" value="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                    <div class="col-sm-6 col-xl-2">
                        <label class="form-label fw-semibold" for="merge-start">Bắt đầu</label>
                        <select class="form-select" id="merge-start" name="start_time" required>
                            <?php for ($hour = 6; $hour <= 22; $hour++): ?>
                                <?php $time = sprintf('%02d:00', $hour); ?>
                                <option value="<?php echo $time; ?>" <?php echo $time === '18:00' ? 'selected' : ''; ?>><?php echo $time; ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div class="col-sm-6 col-xl-2">
                        <label class="form-label fw-semibold" for="merge-end">Kết thúc</label>
                        <select class="form-select" id="merge-end" name="end_time" required>
                            <?php for ($hour = 7; $hour <= 23; $hour++): ?>
                                <?php $time = sprintf('%02d:00', $hour); ?>
                                <option value="<?php echo $time; ?>" <?php echo $time === '19:00' ? 'selected' : ''; ?>><?php echo $time; ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div class="col-md-6 col-xl-2">
                        <label class="form-label fw-semibold" for="merge-price">Giá sân ghép / giờ</label>
                        <input class="form-control" id="merge-price" type="number" name="price_per_hour" min="0" max="999999999999" step="1000" required value="<?php echo array_sum(array_column($pitches, 'price_per_hour')); ?>">
                        <div class="form-text">Mặc định là tổng giá các sân đã chọn; có thể sửa.</div>
                    </div>
                </div>
                <div class="mt-3 d-flex justify-content-end">
                    <button class="btn btn-success" type="submit" id="create-merge-button" disabled>Tạo lịch ghép</button>
                </div>
            </form>
        <?php endif; ?>
    </div>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <h5 class="fw-bold mb-0">Yêu cầu đặt sân 11 từ khách hàng</h5>
        <span class="badge text-bg-warning"><?php echo count(array_filter($requests, static fn ($request) => $request['status'] === 'pending')); ?> đang chờ</span>
    </div>
    <div class="card-body">
        <?php if (!$requests): ?>
            <div class="text-muted">Chưa có yêu cầu sân 11.</div>
        <?php else: ?>
            <div class="d-grid gap-3">
                <?php foreach ($requests as $request): ?>
                    <div class="border rounded p-3">
                        <div class="d-flex justify-content-between align-items-start gap-3 flex-wrap mb-3">
                            <div>
                                <div class="fw-bold">Yêu cầu #<?php echo (int)$request['id']; ?> · <?php echo e($request['customer_name']); ?></div>
                                <div class="small text-muted"><?php echo e($request['customer_phone']); ?><?php echo !empty($request['customer_email']) ? ' · ' . e($request['customer_email']) : ''; ?></div>
                                <div class="small"><?php echo e(formatDate($request['merge_date'])); ?> · <?php echo e(substr($request['start_time'], 0, 5)); ?>–<?php echo e(substr($request['end_time'], 0, 5)); ?></div>
                                <?php if (!empty($request['note'])): ?>
                                    <div class="small text-muted mt-1">Ghi chú: <?php echo e($request['note']); ?></div>
                                <?php endif; ?>
                            </div>
                            <?php if ($request['status'] === 'pending'): ?>
                                <span class="badge text-bg-warning">Chờ kiểm tra sân</span>
                            <?php elseif ($request['status'] === 'matched'): ?>
                                <span class="badge text-bg-success">Đã ghép</span>
                            <?php else: ?>
                                <span class="badge text-bg-secondary">Đã từ chối / hủy</span>
                            <?php endif; ?>
                        </div>

                        <?php if ($request['status'] === 'pending'): ?>
                            <form class="request-assign-form" method="post"
                                  action="<?php echo route('admin/pitch-merges/requests/' . (int)$request['id'] . '/assign'); ?>">
                                <input type="hidden" name="_csrf_token" value="<?php echo e($csrfToken); ?>">
                                <div class="fw-semibold small mb-2">Chọn đúng hai sân đang trống trong khung giờ yêu cầu:</div>
                                <div class="row g-2">
                                    <?php foreach ($request['pitches'] as $pitch): ?>
                                        <div class="col-md-6 col-xl-4">
                                            <label class="border rounded p-2 d-flex gap-2 h-100">
                                                <input class="form-check-input request-pitch-option mt-1" type="checkbox"
                                                       name="pitch_ids[]" value="<?php echo (int)$pitch['id']; ?>:<?php echo (int)$pitch['court_number']; ?>"
                                                       data-name="<?php echo e($pitch['name']); ?>"
                                                       data-address="<?php echo e(trim((string)$pitch['address'])); ?>"
                                                       data-type="<?php echo (int)$pitch['type']; ?>"
                                                       data-court-number="<?php echo (int)$pitch['court_number']; ?>"
                                                       data-price="<?php echo (int)$pitch['price_per_hour']; ?>"
                                                       <?php echo (int)$pitch['is_available'] === 1 ? '' : 'disabled'; ?>>
                                                <span>
                                                    <span class="fw-semibold d-block"><?php echo e($pitch['name']); ?></span>
                                                    <span class="small text-muted d-block">Sân <?php echo (int)$pitch['type']; ?> người · <?php echo formatMoney($pitch['price_per_hour']); ?>/giờ</span>
                                                    <span class="small text-muted d-block"><?php echo e($pitch['address']); ?></span>
                                                    <span class="small <?php echo (int)$pitch['is_available'] === 1 ? 'text-success' : 'text-danger'; ?>">
                                                        <?php echo (int)$pitch['is_available'] === 1 ? 'Đang trống' : 'Đã đặt / đang khóa'; ?>
                                                    </span>
                                                </span>
                                            </label>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                                <div class="request-assign-status small mt-2" aria-live="polite">Chọn đúng hai sân đang trống.</div>
                                <div class="row g-2 mt-2">
                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold">Tên sân ghép</label>
                                        <input class="form-control form-control-sm request-name" name="name" maxlength="100" required
                                               value="Sân 11 ghép yêu cầu #<?php echo (int)$request['id']; ?>">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label small fw-semibold">Giá / giờ</label>
                                        <input class="form-control form-control-sm request-price" type="number" name="price_per_hour"
                                               min="0" max="999999999999" step="1000" required value="0">
                                    </div>
                                    <div class="col-md-2 d-flex align-items-end">
                                        <button class="btn btn-success btn-sm w-100 request-assign-submit" type="submit" disabled>Ghép và báo khách</button>
                                    </div>
                                </div>
                            </form>
                            <form class="mt-2" method="post"
                                  action="<?php echo route('admin/pitch-merges/requests/' . (int)$request['id'] . '/reject'); ?>"
                                  onsubmit="return confirm('Từ chối yêu cầu sân 11 này?');">
                                <input type="hidden" name="_csrf_token" value="<?php echo e($csrfToken); ?>">
                                <button class="btn btn-outline-danger btn-sm" type="submit">Từ chối yêu cầu</button>
                            </form>
                        <?php elseif ($request['status'] === 'matched' && !empty($request['merged_pitch_id'])): ?>
                            <div class="small text-success">
                                Đã ghép <?php echo e($request['merged_name']); ?> · <?php echo formatMoney($request['price_per_hour']); ?>/giờ.
                                Khách có thể vào yêu cầu của họ để đặt và cọc 30%.
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3">
        <h5 class="fw-bold mb-0">Lịch ghép đã tạo</h5>
    </div>
    <div class="card-body p-0">
        <?php if (!$merges): ?>
            <div class="p-4 text-muted">Chưa có lịch ghép sân.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Tên sân ghép</th>
                            <th>Sân thành phần</th>
                            <th>Thời gian</th>
                            <th>Sức chứa</th>
                            <th>Giá/giờ</th>
                            <th>Trạng thái</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($merges as $merge): ?>
                            <tr>
                                <td>
                                    <div class="fw-semibold"><?php echo e($merge['merged_name']); ?></div>
                                    <div class="small text-muted"><?php echo e($merge['address']); ?></div>
                                </td>
                                <td><?php echo e($merge['component_names']); ?></td>
                                <td><?php echo e(formatDate($merge['merge_date'])); ?><br><?php echo e(substr($merge['start_time'], 0, 5)); ?>–<?php echo e(substr($merge['end_time'], 0, 5)); ?></td>
                                <td><?php echo (int)$merge['type']; ?> người</td>
                                <td><?php echo formatMoney($merge['price_per_hour']); ?></td>
                                <td>
                                    <?php if ($merge['status'] === 'active'): ?>
                                        <span class="badge bg-success-subtle text-success">Đang áp dụng</span>
                                        <?php if ((int)$merge['active_bookings'] > 0): ?>
                                            <div class="small text-muted mt-1"><?php echo (int)$merge['active_bookings']; ?> booking</div>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="badge bg-secondary-subtle text-secondary">Đã hủy</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">
                                    <?php if ($merge['status'] === 'active'): ?>
                                        <form method="post" action="<?php echo route('admin/pitch-merges/' . (int)$merge['id'] . '/cancel'); ?>"
                                              onsubmit="return confirm('Hủy lịch ghép này?');">
                                            <input type="hidden" name="_csrf_token" value="<?php echo e($csrfToken); ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger">Hủy ghép</button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
(() => {
    const options = Array.from(document.querySelectorAll('.merge-pitch-option'));
    const price = document.getElementById('merge-price');
    const name = document.getElementById('merge-name');
    const mergeType = document.getElementById('merge-type');
    const status = document.getElementById('pitch-merge-status');
    const submit = document.getElementById('create-merge-button');
    if (!price || !name || !mergeType || !status || !submit) return;

    const updateDefaults = () => {
        const selected = options.filter(option => option.checked);
        const total = selected.reduce((sum, option) => sum + Number(option.dataset.price || 0), 0);
        price.value = String(total);
        if (!name.dataset.edited) {
            name.value = selected.length
                ? 'Sân ghép: ' + selected.map(option => `${option.dataset.type} người sân ${option.dataset.courtNumber}`).join(' + ')
                : 'Sân ghép';
        }
        updateEligibility();
    };

    const updateEligibility = () => {
        const selected = options.filter(option => option.checked);
        const addressesMatch = selected.length >= 2
            && selected[0].dataset.address !== ''
            && selected.every(option => option.dataset.address === selected[0].dataset.address);
        const types = selected.map(option => Number(option.dataset.type)).sort((a, b) => a - b).join('+');
        const elevenValid = selected.length === 2
            && (types === '5+7' || types === '7+7');
        const countValid = mergeType.value !== '11' || elevenValid;
        const eligible = selected.length >= 2 && addressesMatch && countValid;
        submit.disabled = !eligible;

        if (mergeType.value === '11' && selected.length !== 2) {
            status.textContent = 'Chế độ sân 11 người cần chọn đúng hai sân.';
            status.className = 'form-text mt-2 text-danger';
        } else if (mergeType.value === '11' && !elevenValid) {
            status.textContent = 'Sân 11 chỉ ghép hai sân 7 người hoặc một sân 7 với một sân 5.';
            status.className = 'form-text mt-2 text-danger';
        } else if (selected.length < 2) {
            status.textContent = 'Chọn ít nhất hai sân cùng địa chỉ; admin sẽ kiểm tra lịch trống.';
            status.className = 'form-text mt-2 text-muted';
        } else if (!addressesMatch) {
            status.textContent = 'Các sân ghép phải có cùng địa chỉ.';
            status.className = 'form-text mt-2 text-danger';
        } else {
            status.textContent = 'Đã chọn đủ sân. Lịch đặt và khóa sân sẽ được kiểm tra khi tạo.';
            status.className = 'form-text mt-2 text-success';
        }
    };

    options.forEach(option => option.addEventListener('change', updateDefaults));
    mergeType.addEventListener('change', () => {
        updateEligibility();
    });
    name.addEventListener('input', () => { name.dataset.edited = '1'; });
    updateDefaults();
})();

document.querySelectorAll('.request-assign-form').forEach(form => {
    const options = Array.from(form.querySelectorAll('.request-pitch-option'));
    const price = form.querySelector('.request-price');
    const name = form.querySelector('.request-name');
    const status = form.querySelector('.request-assign-status');
    const submit = form.querySelector('.request-assign-submit');
    const update = () => {
        const selected = options.filter(option => option.checked);
        const total = selected.reduce((sum, option) => sum + Number(option.dataset.price || 0), 0);
        price.value = String(total);
        if (!name.dataset.edited) {
            name.value = selected.length
                ? 'Sân 11 ghép: ' + selected.map(option => `${option.dataset.type} người sân ${option.dataset.courtNumber}`).join(' + ')
                : 'Sân 11 ghép yêu cầu';
        }
        const sameAddress = selected.length === 2
            && selected[0].dataset.address !== ''
            && selected.every(option => option.dataset.address === selected[0].dataset.address);
        const types = selected.map(option => Number(option.dataset.type)).sort((a, b) => a - b).join('+');
        const valid11 = types === '5+7' || types === '7+7';
        submit.disabled = selected.length !== 2 || !sameAddress || !valid11;
        status.textContent = selected.length !== 2
            ? 'Chọn đúng hai sân đang trống.'
            : (!sameAddress
                ? 'Chọn hai sân cùng địa chỉ.'
                : (!valid11
                    ? 'Chỉ ghép hai sân 7 người hoặc một sân 7 với một sân 5.'
                    : 'Hai sân cùng địa chỉ và đang trống; máy chủ sẽ kiểm tra lại lịch trước khi ghép.'));
        status.className = 'small mt-2 ' + (submit.disabled ? 'text-danger' : 'text-success');
    };
    options.forEach(option => option.addEventListener('change', update));
    name.addEventListener('input', () => { name.dataset.edited = '1'; });
    update();
});
</script>
@endsection
