@extends('layouts.admin')
@section('title', 'Thêm sân bóng')
@section('content')

<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="fw-bold mb-0">Thêm sân bóng</h3>
    <a href="<?php echo route('admin/pitches'); ?>" class="btn btn-outline-secondary">← Danh sách sân</a>
</div>

<?php if ($error): ?>
    <div class="alert alert-danger" role="alert"><?php echo $error; ?></div>
<?php endif; ?>

<div class="card border-0 shadow-sm">
    <div class="card-body p-4">
        <form method="post" action="<?php echo route('admin/pitches'); ?>" enctype="multipart/form-data">
            <div class="row g-4">
                <div class="col-lg-6">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Tên sân <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" required
                               value="<?php echo htmlspecialchars($old['name'] ?? ''); ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Loại sân <span class="text-danger">*</span></label>
                        <select name="type" class="form-select" required>
                            <?php foreach ([5,7,11] as $t): ?>
                                <option value="<?php echo $t; ?>" <?php echo (isset($old['type']) && (int)$old['type'] === $t) ? 'selected' : ''; ?>>Sân <?php echo $t; ?> người</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Giá thuê / giờ (₫) <span class="text-danger">*</span></label>
                        <input type="number" name="price_per_hour" class="form-control" min="0" required
                               value="<?php echo htmlspecialchars($old['price_per_hour'] ?? '0'); ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Số sân con</label>
                        <input type="number" name="field_count" class="form-control" min="1" max="50" required
                               value="<?php echo e($old['field_count'] ?? 1); ?>">
                        <div class="form-text">Ví dụ sân bóng có 8 mặt sân: nhập 8.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Địa chỉ sân</label>
                        <input type="text" name="address" class="form-control" maxlength="255"
                               value="<?php echo e($old['address'] ?? ''); ?>" placeholder="Số nhà, đường, phường/xã, quận/huyện, Hà Nội">
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-sm-6">
                            <label class="form-label fw-semibold">Mở cửa</label>
                            <select name="opening_time" class="form-select" required>
                                <?php for ($hour = 0; $hour <= 23; $hour++): ?>
                                    <?php $timeValue = sprintf('%02d:00', $hour); ?>
                                    <option value="<?php echo $timeValue; ?>" <?php echo ($old['opening_time'] ?? '06:00') === $timeValue ? 'selected' : ''; ?>>
                                        <?php echo $timeValue; ?>
                                    </option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label fw-semibold">Đóng cửa</label>
                            <select name="closing_time" class="form-select" required>
                                <?php for ($hour = 1; $hour <= 23; $hour++): ?>
                                    <?php $timeValue = sprintf('%02d:00', $hour); ?>
                                    <option value="<?php echo $timeValue; ?>" <?php echo ($old['closing_time'] ?? '23:00') === $timeValue ? 'selected' : ''; ?>>
                                        <?php echo $timeValue; ?>
                                    </option>
                                <?php endfor; ?>
                                <option value="00:00" <?php echo ($old['closing_time'] ?? '23:00') === '00:00' ? 'selected' : ''; ?>>00:00 (24:00)</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Trạng thái</label>
                        <select name="status" class="form-select">
                            <option value="active" <?php echo !isset($old['status']) || $old['status'] === 'active' ? 'selected' : ''; ?>>Hoạt động</option>
                            <option value="inactive" <?php echo (isset($old['status']) && $old['status'] === 'inactive') ? 'selected' : ''; ?>>Tạm dừng</option>
                        </select>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Ảnh sân</label>
                        <input type="file" name="image" accept="image/*" class="form-control">
                        <small class="text-muted d-block mt-1">Để trống nếu chưa có ảnh</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Mô tả</label>
                        <textarea name="description" rows="6" class="form-control"><?php echo htmlspecialchars($old['description'] ?? ''); ?></textarea>
                    </div>
                    <hr>
                    <h6 class="fw-bold mb-3">Tiện ích sân</h6>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Chất lượng mặt cỏ</label>
                        <input type="text" name="grass_quality" class="form-control" maxlength="100"
                               value="<?php echo e($old['grass_quality'] ?? ''); ?>" placeholder="Ví dụ: Cỏ nhân tạo, mới thay">
                    </div>
                    <div class="row g-3">
                        <?php foreach ([
                            'has_lighting' => 'Hệ thống đèn chiếu sáng',
                            'has_changing_room' => 'Phòng thay đồ / nhà vệ sinh',
                            'has_parking' => 'Bãi gửi xe',
                        ] as $field => $label): ?>
                            <div class="col-12">
                                <label class="form-label fw-semibold" for="<?php echo e($field); ?>"><?php echo e($label); ?></label>
                                <select id="<?php echo e($field); ?>" name="<?php echo e($field); ?>" class="form-select">
                                    <option value="1" <?php echo ($old[$field] ?? '0') === '1' ? 'selected' : ''; ?>>Có</option>
                                    <option value="0" <?php echo ($old[$field] ?? '0') !== '1' ? 'selected' : ''; ?>>Không</option>
                                </select>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="mt-3">
                        <label class="form-label fw-semibold">Dịch vụ đi kèm</label>
                        <textarea name="extra_services" rows="3" maxlength="1000" class="form-control"
                                  placeholder="Ví dụ: Thuê áo, thuê bóng, nước uống"><?php echo e($old['extra_services'] ?? ''); ?></textarea>
                    </div>
                </div>
            </div>

            <hr class="my-4">
            <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                <div>
                    <h5 class="fw-bold mb-1">Giá theo khung giờ</h5>
                    <div class="text-muted small">Cố định 3 mức giá và áp dụng phụ phí riêng cho cuối tuần.</div>
                </div>
            </div>
            <div class="row g-3">
                <div class="col-md-6 col-xl-3">
                    <label class="form-label fw-semibold">Giá đêm - sáng</label>
                    <input type="number" name="fixed_prices[night]" class="form-control" min="0" value="<?php echo (int)($old['fixed_prices']['night'] ?? 250000); ?>" required>
                    <div class="form-text">20:00 - 06:00</div>
                </div>
                <div class="col-md-6 col-xl-3">
                    <label class="form-label fw-semibold">Giá ban ngày</label>
                    <input type="number" name="fixed_prices[day]" class="form-control" min="0" value="<?php echo (int)($old['fixed_prices']['day'] ?? 275000); ?>" required>
                    <div class="form-text">06:00 - 17:00</div>
                </div>
                <div class="col-md-6 col-xl-3">
                    <label class="form-label fw-semibold">Giá giờ vàng</label>
                    <input type="number" name="fixed_prices[golden]" class="form-control" min="0" value="<?php echo (int)($old['fixed_prices']['golden'] ?? 600000); ?>" required>
                    <div class="form-text">17:00 - 20:00</div>
                </div>
                <div class="col-md-6 col-xl-3">
                    <label class="form-label fw-semibold">Tăng giá cuối tuần</label>
                    <div class="input-group">
                        <input type="number" name="fixed_prices[weekend_extra]" class="form-control" min="0" max="100" value="<?php echo (int)($old['fixed_prices']['weekend_extra'] ?? 10); ?>" required>
                        <span class="input-group-text">%</span>
                    </div>
                    <div class="form-text">Thứ 7 - Chủ nhật</div>
                </div>
            </div>

            <div class="d-flex gap-2 mt-4 justify-content-end">
                <a href="<?php echo route('admin/pitches'); ?>" class="btn btn-outline-secondary">Hủy</a>
                <button type="submit" class="btn btn-success px-4">Lưu sân</button>
            </div>
        </form>
    </div>
</div>


@endsection
