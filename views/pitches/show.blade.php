<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($pitch['name']); ?> — Đặt sân</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        html, body {
            font-family: "Segoe UI", Tahoma, Arial, sans-serif;
            color: #1f2937;
        }
        .slot-badge {
            font-size: 0.8rem;
            padding: 6px;
            border-radius: 6px;
            min-height: 54px;
        }
        .slot-select {
            width: 100%;
            border: 1px solid transparent;
            transition: background-color .15s ease, border-color .15s ease;
        }
        .slot-select:not(:disabled) { cursor: pointer; }
        .slot-select:disabled { cursor: not-allowed; opacity: .75; }
        .slot-select.is-selected {
            background-color: #198754 !important;
            border: 3px solid #000 !important;
            box-shadow: inset 0 0 0 1px #000 !important;
            color: #fff !important;
        }
        .slot-select.is-selected-range-start {
            border-left-color: #000 !important;
        }
        .slot-select.is-selected-range-end {
            border-right-color: #000 !important;
        }
        .weekday-slot-option {
            border: 1px solid #ced4da;
            border-radius: .375rem;
            padding: .35rem .65rem;
            white-space: nowrap;
        }
        .weekday-slot-option:has(input:checked) {
            border-color: #198754;
            background: #d1e7dd;
        }
    </style>
    <link href="<?php echo route('site-theme'); ?>" rel="stylesheet">
</head>
<body>

@include('partials.public-nav', ['activeNav' => 'pitches'])

<div class="container py-5">

    <?php if ($success): ?>
        <div class="alert alert-success" role="alert"><?php echo $success; ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-danger" role="alert"><?php echo $error; ?></div>
    <?php endif; ?>

    <div class="row g-4">
        <div class="col-lg-6">
            <a href="<?php echo route('/'); ?>" class="text-decoration-none small text-success mb-3 d-inline-block">← Quay lại danh sách sân</a>
            <img src="<?php echo $pitch['image'] ? (str_starts_with($pitch['image'], 'http') ? $pitch['image'] : file_url($pitch['image'])) : 'https://coresg-normal.trae.ai/api/ide/v1/text_to_image?prompt=Football%20field%20green%20grass%20aerial&image_size=square'; ?>"
                 class="w-100 rounded shadow-sm mb-4"
                 style="height:320px; object-fit:cover;"
                 alt="<?php echo htmlspecialchars($pitch['name']); ?>">
            <h2 class="fw-bold mb-2"><?php echo htmlspecialchars($pitch['name']); ?></h2>
            <div class="d-flex flex-wrap gap-2 mb-3">
                <span class="badge bg-success-subtle text-success border border-success-subtle"><?php echo !empty($pitch['is_merged']) ? 'Sân ghép · ' : 'Sân '; ?><?php echo (int)$pitch['type']; ?> người</span>
                <?php if (!empty($merge)): ?>
                    <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle">
                        <?php echo e(formatDate($merge['merge_date'])); ?> · <?php echo e(substr($merge['start_time'], 0, 5)); ?>–<?php echo e(substr($merge['end_time'], 0, 5)); ?>
                    </span>
                <?php endif; ?>
                <span class="text-success fw-bold fs-5">Giá thường: <?php echo formatMoney($pitch['price_per_hour']); ?> / giờ</span>
                <span class="badge <?php echo ($pitch['status'] ?? 'active') === 'active' ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-secondary-subtle text-secondary border border-secondary-subtle'; ?>">
                    <?php echo (($pitch['status'] ?? 'active') === 'active') ? 'Đang hoạt động' : 'Tạm đóng'; ?>
                </span>
            </div>

            <div class="d-flex flex-wrap gap-2 mb-4">
                <button type="button" class="btn btn-outline-success save-pitch-btn" data-pitch-id="<?php echo (int)$pitch['id']; ?>">
                    <span class="icon me-1">♡</span><span class="label">Lưu sân</span>
                </button>
                <button type="button" class="btn btn-outline-primary share-pitch-btn">
                    <span class="me-1">↗</span> Chia sẻ sân
                </button>
            </div>

            <?php if (!empty($pitch['description'])): ?>
                <p class="text-muted"><?php echo nl2br(htmlspecialchars($pitch['description'])); ?></p>
            <?php endif; ?>

            <section class="card border-0 shadow-sm mt-4">
                <div class="card-body">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <div>
                            <h3 class="h5 fw-bold mb-1">Đánh giá sân</h3>
                            <div class="text-secondary small">
                                <?php if ($ratingSummary['total'] > 0): ?>
                                    <span class="text-warning"><?php echo str_repeat('★', (int)round($ratingSummary['average'])); ?></span>
                                    <?php echo number_format($ratingSummary['average'], 1); ?>/5 · <?php echo (int)$ratingSummary['total']; ?> lượt đánh giá
                                <?php else: ?>
                                    Chưa có đánh giá
                                <?php endif; ?>
                            </div>
                        </div>
                        <a class="btn btn-sm btn-outline-success" href="<?php echo route('my-bookings'); ?>">Đánh giá sau khi đặt sân</a>
                    </div>
                    <?php if (!$ratings): ?>
                        <p class="text-secondary mb-0">Hãy là người đầu tiên chia sẻ trải nghiệm sân này sau khi hoàn thành lượt đặt.</p>
                    <?php else: ?>
                        <div class="d-grid gap-3">
                            <?php foreach ($ratings as $rating): ?>
                                <article class="border-top pt-3">
                                    <div class="d-flex justify-content-between gap-2">
                                        <strong>Khách hàng đã đặt sân</strong>
                                        <span class="text-warning" aria-label="<?php echo (int)$rating['rating']; ?> trên 5 sao">
                                            <?php echo str_repeat('★', (int)$rating['rating']); ?><?php echo str_repeat('☆', 5 - (int)$rating['rating']); ?>
                                        </span>
                                    </div>
                                    <div class="small text-secondary">Đã đặt sân ngày <?php echo e(formatDate($rating['booking_date'])); ?></div>
                                    <?php if (!empty($rating['comment'])): ?>
                                        <p class="mb-0 mt-2"><?php echo nl2br(e($rating['comment'])); ?></p>
                                    <?php endif; ?>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </section>

            <div class="card border-0 bg-light mt-4">
                <div class="card-body">
                    <h6 class="fw-bold mb-3">Thông tin tổng quan sân</h6>
                    <div class="row g-3 small">
                        <div class="col-md-6">
                            <div class="text-secondary mb-1">Địa chỉ</div>
                            <div class="fw-semibold"><?php echo !empty($pitch['address']) ? e($pitch['address']) : 'Chưa cập nhật'; ?></div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-secondary mb-1">Hotline</div>
                            <div class="fw-semibold"><?php echo !empty($pitch['hotline']) ? e($pitch['hotline']) : 'Chưa cập nhật'; ?></div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-secondary mb-1">Giờ mở cửa</div>
                            <div class="fw-semibold"><?php echo e(formatTime($pitch['opening_time'] ?? '06:00')); ?></div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-secondary mb-1">Giờ đóng cửa</div>
                            <div class="fw-semibold"><?php echo e(formatTime($pitch['closing_time'] ?? '23:00')); ?></div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-secondary mb-1">Quy mô</div>
                            <div class="fw-semibold">Sân <?php echo (int)($pitch['type'] ?? 5); ?> người</div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-secondary mb-1">Số lượng sân</div>
                            <div class="fw-semibold"><?php echo !empty($pitch['field_count']) ? (int)$pitch['field_count'] : 1; ?> sân</div>
                        </div>
                    </div>
                </div>
            </div>

            <?php
                $basePrice = (float)$pitch['price_per_hour'];
                $priceByHour = [];
                foreach ($timePrices as $priceRow) {
                    $priceByHour[] = [
                        'from' => substr($priceRow['start_time'], 0, 5),
                        'to' => substr($priceRow['end_time'], 0, 5),
                        'weekday' => (float)$priceRow['weekday_price'],
                        'weekend' => (float)$priceRow['weekend_price'],
                    ];
                }
                $fixedPriceRows = [
                    ['name' => 'Đêm - sáng', 'from' => '20:00', 'to' => '06:00', 'weekday' => 0, 'weekend' => 0],
                    ['name' => 'Ban ngày', 'from' => '06:00', 'to' => '17:00', 'weekday' => 0, 'weekend' => 0],
                    ['name' => 'Giờ vàng', 'from' => '17:00', 'to' => '20:00', 'weekday' => 0, 'weekend' => 0],
                ];
                foreach ($priceByHour as $slot) {
                    $hour = (int)substr($slot['from'], 0, 2);
                    $index = $hour >= 17 && $hour < 20 ? 2 : ($hour >= 6 && $hour < 17 ? 1 : 0);
                    if ($fixedPriceRows[$index]['weekday'] === 0) {
                        $fixedPriceRows[$index]['weekday'] = $slot['weekday'];
                        $fixedPriceRows[$index]['weekend'] = $slot['weekend'];
                    }
                }
            ?>
            <div class="card border-0 bg-light mt-4">
                <div class="card-body">
                    <h6 class="fw-bold mb-3">Bảng giá thuê sân</h6>
                    <div class="small text-muted mb-3">Giá thuê theo giờ: <strong class="text-success"><?php echo formatMoney($basePrice); ?></strong> / 1 giờ</div>
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered align-middle mb-0 bg-white">
                            <thead class="table-light">
                                <tr>
                                    <th>Khung giờ</th>
                                    <th>Thứ 2 - 6</th>
                                    <th>Thứ 7 - CN</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($fixedPriceRows as $slot): ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo e($slot['name']); ?></strong><br>
                                            <span class="text-muted"><?php echo e($slot['from']); ?> - <?php echo e($slot['to']); ?></span>
                                        </td>
                                        <td><?php echo formatMoney($slot['weekday']); ?></td>
                                        <td><?php echo formatMoney($slot['weekend']); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="small text-muted mt-3 mb-0">
                        Chi phí đã bao gồm:<br>
                        - Sân bóng theo giờ đã chọn<br>
                        - Vệ sinh khu vực sân<br>
                        - Quản lý nhân sự và bảo vệ sân<br>
                        - Bảng chỉ số thời gian / lịch đặt<br>
                        <span class="d-block mt-2">Không bao gồm:</span>
                        - Dịch vụ kèm theo như bóng, nước uống, thuê đồ thể thao<br>
                        - Phí cọc nếu khách yêu cầu đặt trước<br>
                        - Các tiện ích ngoài quy định theo hợp đồng
                    </div>
                </div>
            </div>

            <div class="card border-0 bg-light mt-4">
                <div class="card-body">
                    <h6 class="fw-bold mb-3">Thông tin sân và tiện ích</h6>
                    <div class="small mb-2"><strong>Mã sân:</strong> S<?php echo str_pad((string)$pitch['id'], 3, '0', STR_PAD_LEFT); ?></div>
                    <div class="small mb-2"><strong>Địa chỉ:</strong> <?php echo !empty($pitch['address']) ? e($pitch['address']) : 'Chưa cập nhật'; ?></div>
                    <div class="small mb-2"><strong>Giờ hoạt động:</strong>
                        <?php echo e(formatTime($pitch['opening_time'] ?? '06:00')); ?> - <?php echo e(formatTime($pitch['closing_time'] ?? '23:00')); ?>
                    </div>
                    <div class="border-top mt-3 pt-3">
                        <h6 class="fw-semibold mb-2">Tiện ích sân</h6>
                        <div class="small mb-2">
                            <strong>Chất lượng mặt cỏ:</strong>
                            <?php echo !empty($pitch['grass_quality']) ? e($pitch['grass_quality']) : '<span class="text-muted">Chưa cập nhật</span>'; ?>
                        </div>
                        <div class="d-flex flex-column gap-2">
                            <?php foreach ([
                                'has_lighting' => 'Hệ thống đèn chiếu sáng',
                                'has_changing_room' => 'Phòng thay đồ / nhà vệ sinh',
                                'has_parking' => 'Bãi gửi xe',
                            ] as $field => $label): ?>
                                <div class="d-flex justify-content-between align-items-center small">
                                    <span><?php echo e($label); ?></span>
                                    <?php if (!empty($pitch[$field])): ?>
                                        <span class="badge bg-success-subtle text-success border border-success-subtle">Có</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle">Không</span>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div class="small mt-3">
                        <strong>Dịch vụ đi kèm:</strong>
                        <?php echo !empty($pitch['extra_services']) ? nl2br(e($pitch['extra_services'])) : '<span class="text-muted">Chưa cập nhật</span>'; ?>
                    </div>
                </div>
            </div>

        </div>

        <div class="col-lg-6">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <h4 class="fw-bold mb-4">Thông tin đặt sân</h4>

                    <?php if (empty($currentUser) || ($currentUser['role'] ?? '') !== 'USER'): ?>
                        <div class="alert alert-info">
                            Vui lòng <a href="<?php echo route('login'); ?>">đăng nhập</a> hoặc
                            <a href="<?php echo route('register'); ?>">đăng ký tài khoản khách</a> để đặt sân và quản lý đơn.
                        </div>
                    <?php endif; ?>

                    <form method="get" action="" class="mb-4" id="statusViewForm">
                        <label class="form-label fw-semibold">Xem tình trạng sân theo ngày:</label>
                        <div class="row g-2">
                            <div class="col-sm-6">
                                <input type="date"
                                       name="date"
                                       id="statusViewDate"
                                       value="<?php echo htmlspecialchars($date); ?>"
                                       min="<?php echo date('Y-m-d'); ?>"
                                       <?php if (!empty($merge)): ?>max="<?php echo e($merge['merge_date']); ?>"<?php endif; ?>
                                       <?php if (!empty($merge)): ?>readonly<?php endif; ?>
                                       class="form-control"
                                       required>
                            </div>
                            <?php if (empty($merge)): ?>
                            <div class="col-sm-4">
                                <select name="court" class="form-select" aria-label="Chọn sân con">
                                    <?php for ($court = 1; $court <= $fieldCount; $court++): ?>
                                        <option value="<?php echo $court; ?>" <?php echo $court === $courtNumber ? 'selected' : ''; ?>>
                                            Sân <?php echo $court; ?>
                                        </option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                            <div class="col-sm-2">
                            <button type="submit" class="btn btn-outline-success">Xem lịch</button>
                            </div>
                            <?php endif; ?>
                        </div>
                    </form>

                    <?php if (!empty($merge)): ?>
                        <div class="alert alert-info py-2">
                            <?php if (!empty($merge['reserved_for_user_id'])): ?>
                                Yêu cầu của bạn đã được ghép. Chỉ đặt được đúng khung giờ <?php echo e(substr($merge['start_time'], 0, 5)); ?>–<?php echo e(substr($merge['end_time'], 0, 5)); ?>.
                            <?php else: ?>
                                Đây là lịch ghép tạm; chỉ có thể đặt trong ngày và khung giờ trên.
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <form method="post" id="bookingForm" action="<?php echo route('bookings'); ?>" novalidate>
                        <input type="hidden" name="_csrf_token" value="<?php echo e(csrfToken()); ?>">
                        <input type="hidden" name="pitch_id" value="<?php echo (int)$pitch['id']; ?>">
                        <input type="hidden" name="court_number" value="<?php echo (int)$courtNumber; ?>">
                        <input type="hidden" name="booking_date" value="<?php echo htmlspecialchars($date); ?>">

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Hình thức đặt sân</label>
                            <select name="booking_mode" id="booking_mode" class="form-select">
                                <option value="single" <?php echo ($old['booking_mode'] ?? 'single') === 'single' ? 'selected' : ''; ?>>Đặt một lần</option>
                                <?php if (empty($merge)): ?>
                                <option value="monthly" <?php echo ($old['booking_mode'] ?? '') === 'monthly' ? 'selected' : ''; ?>>Đặt cố định theo tháng (đủ 30 ngày)</option>
                                <option value="monthly_weekdays" <?php echo ($old['booking_mode'] ?? '') === 'monthly_weekdays' ? 'selected' : ''; ?>>Đặt cố định theo các ngày trong tuần của tháng</option>
                                <?php endif; ?>
                            </select>
                        </div>

                        <div id="monthlyFields" class="row g-3 mb-3 d-none">
                            <div class="col-12">
                                <label class="form-label fw-semibold" for="booking_start_date">Ngày bắt đầu</label>
                                <input type="date" id="booking_start_date" name="booking_start_date"
                                       class="form-control" disabled
                                       min="<?php echo date('Y-m-d'); ?>"
                                       value="<?php echo htmlspecialchars($old['booking_start_date'] ?? $bookingStartDate); ?>">
                            </div>
                            <div class="col-12 small text-muted" id="dailyMonthlyHint">
                                Khung giờ đã chọn được giữ liên tục <strong>30 ngày</strong> kể từ ngày bắt đầu
                                (tính cả ngày nghỉ). Nếu có ngày bị đặt hoặc sân bị khóa, yêu cầu sẽ không được tạo
                                để tránh giữ lịch thiếu buổi.
                            </div>
                            <fieldset class="col-12 d-none" id="weekdayFields" disabled>
                                <legend class="form-label fw-semibold mb-2">Các ngày trong tuần</legend>
                                <div class="d-flex flex-wrap gap-3">
                                    <?php
                                        $weekdayOptions = [
                                            1 => 'Thứ 2',
                                            2 => 'Thứ 3',
                                            3 => 'Thứ 4',
                                            4 => 'Thứ 5',
                                            5 => 'Thứ 6',
                                            6 => 'Thứ 7',
                                            7 => 'Chủ nhật',
                                        ];
                                        $oldWeekdays = array_map(
                                            'intval',
                                            is_array($old['booking_weekdays'] ?? null) ? $old['booking_weekdays'] : []
                                        );
                                    ?>
                                    <?php foreach ($weekdayOptions as $weekday => $label): ?>
                                        <div class="form-check">
                                            <input class="form-check-input booking-weekday" type="checkbox"
                                                   id="booking-weekday-<?php echo $weekday; ?>"
                                                   name="booking_weekdays[]" value="<?php echo $weekday; ?>"
                                                   <?php echo in_array($weekday, $oldWeekdays, true) ? 'checked' : ''; ?>>
                                            <label class="form-check-label" for="booking-weekday-<?php echo $weekday; ?>">
                                                <?php echo e($label); ?>
                                            </label>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                                <div class="small text-muted mt-2">
                                    Chọn ít nhất một thứ. Lịch được áp dụng từ ngày bắt đầu đến hết tháng đó.
                                    Nếu một buổi bị đặt hoặc sân bị khóa, toàn bộ yêu cầu sẽ không được tạo.
                                </div>
                            </fieldset>
                            <div class="col-12 d-none" id="weekdaySlotTable">
                                <label class="form-label fw-semibold">Khung giờ theo từng thứ</label>
                                <p class="small text-muted mb-2">
                                    Chọn một hoặc nhiều khung giờ liền nhau cho mỗi thứ. Khung giờ lấy theo giờ hoạt động của sân.
                                </p>
                                <div class="table-responsive border rounded bg-white">
                                    <table class="table table-sm table-bordered align-middle mb-0">
                                        <thead class="table-light">
                                            <tr>
                                                <th scope="col">Thứ</th>
                                                <th scope="col">Chọn khung giờ</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php
                                                $oldWeekdaySlots = is_array($old['booking_weekday_slots'] ?? null)
                                                    ? $old['booking_weekday_slots']
                                                    : [];
                                            ?>
                                            <?php foreach ($weekdayOptions as $weekday => $label): ?>
                                                <tr class="weekday-slot-row d-none" data-weekday-slot-row="<?php echo $weekday; ?>">
                                                    <th scope="row" class="text-nowrap"><?php echo e($label); ?></th>
                                                    <td>
                                                        <div class="d-flex flex-wrap gap-2">
                                                            <?php foreach ($hourSlots as $slotIndex => $slot): ?>
                                                                <?php
                                                                    $weekdayUnavailable = (int)date('N', strtotime($date)) === (int)$weekday
                                                                        && (isset($takenSlots[$slotIndex]) || isset($lockedSlots[$slotIndex]) || isset($pastSlots[$slotIndex]));
                                                                ?>
                                                                <label class="weekday-slot-option">
                                                                    <input class="form-check-input booking-weekday-slot me-1"
                                                                           type="checkbox"
                                                                           name="booking_weekday_slots[<?php echo $weekday; ?>][]"
                                                                           value="<?php echo (int)$slotIndex; ?>"
                                                                           data-weekday="<?php echo $weekday; ?>"
                                                                           data-start="<?php echo e($slot['start']); ?>"
                                                                           data-end="<?php echo e($slot['end']); ?>"
                                                                           data-start-sec="<?php echo (int)$slot['start_sec']; ?>"
                                                                           data-end-sec="<?php echo (int)$slot['end_sec']; ?>"
                                                                           data-unavailable="<?php echo $weekdayUnavailable ? '1' : '0'; ?>"
                                                                           <?php echo in_array((string)$slotIndex, array_map('strval', is_array($oldWeekdaySlots[$weekday] ?? null) ? $oldWeekdaySlots[$weekday] : []), true) ? 'checked' : ''; ?>
                                                                           disabled>
                                                                    <?php echo e($slot['label']); ?>
                                                                    <?php if ($weekdayUnavailable): ?>
                                                                        <small class="text-danger ms-1">(Đã đặt / khóa / đã qua)</small>
                                                                    <?php endif; ?>
                                                                </label>
                                                            <?php endforeach; ?>
                                                        </div>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                                <div class="small text-danger mt-2 d-none" id="weekdaySlotError" role="alert"></div>
                            </div>
                            <div class="col-12 small text-success fw-semibold" id="monthlyRangePreview"></div>
                        </div>

                        <div class="row g-3 mb-3" id="regularTimeFields">
                            <?php if (!empty($merge['reserved_for_user_id'])): ?>
                                <input type="hidden" id="start_time" name="start_time" value="<?php echo e(substr($merge['start_time'], 0, 5)); ?>">
                                <input type="hidden" id="end_time" name="end_time" value="<?php echo e(substr($merge['end_time'], 0, 5)); ?>">
                            <?php else: ?>
                                <div class="col-6">
                                    <label class="form-label fw-semibold">Giờ bắt đầu <span class="text-danger">*</span></label>
                                    <input type="time" id="start_time" name="start_time"
                                           value="<?php echo htmlspecialchars($old['start_time'] ?? '00:00'); ?>"
                                           min="<?php echo htmlspecialchars($minStart); ?>"
                                           max="<?php echo htmlspecialchars($maxStart); ?>"
                                           class="form-control" required>
                                </div>
                                <div class="col-6">
                                    <label class="form-label fw-semibold">Giờ kết thúc <span class="text-danger">*</span></label>
                                    <input type="time" id="end_time" name="end_time"
                                           value="<?php echo htmlspecialchars($old['end_time'] ?? '00:00'); ?>"
                                           min="<?php echo htmlspecialchars($minEnd); ?>"
                                           max="<?php echo htmlspecialchars($maxEnd); ?>"
                                           class="form-control" required>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="card border-0 bg-light mb-4" id="dailyAvailabilityTable">
                            <?php if (!empty($merge['reserved_for_user_id'])): ?>
                                <div class="card-body">
                                    Khung giờ đặt: <strong><?php echo e(substr($merge['start_time'], 0, 5)); ?>–<?php echo e(substr($merge['end_time'], 0, 5)); ?></strong>
                                </div>
                            <?php else: ?>
                            <div class="card-body">
                                <h6 class="fw-bold mb-3">Tình trạng Sân <?php echo (int)$courtNumber; ?> — Ngày <?php echo formatDate($date); ?></h6>
                                <div class="row g-2">
                                    <?php
                                        $isWeekend = in_array((int)date('N', strtotime($date)), [6, 7], true);
                                        $statusPriceTable = [];
                                        foreach ($timePrices as $priceRow) {
                                            $statusPriceTable[] = [
                                                'from' => substr($priceRow['start_time'], 0, 5),
                                                'to' => substr($priceRow['end_time'], 0, 5),
                                                'rate' => (float)($isWeekend ? $priceRow['weekend_price'] : $priceRow['weekday_price']),
                                            ];
                                        }
                                    ?>
                                    <?php foreach ($hourSlots as $idx => $s): ?>
                                        <?php
                                            $locked = isset($lockedSlots[$idx]);
                                            $taken = isset($takenSlots[$idx]);
                                            $past = isset($pastSlots[$idx]);
                                            $unavailable = $locked || $taken || $past;
                                            $slotRate = (float)$pitch['price_per_hour'];
                                            foreach ($statusPriceTable as $priceBlock) {
                                                $openingSec = ((int)substr($openingTime, 0, 2) * 3600)
                                                    + ((int)substr($openingTime, 3, 2) * 60);
                                                $priceStart = ((int)substr($priceBlock['from'], 0, 2) * 3600)
                                                    + ((int)substr($priceBlock['from'], 3, 2) * 60);
                                                $priceEnd = ((int)substr($priceBlock['to'], 0, 2) * 3600)
                                                    + ((int)substr($priceBlock['to'], 3, 2) * 60);
                                                if ($priceBlock['to'] === '00:00') $priceEnd = 86400;
                                                if ($priceStart < $openingSec) $priceStart += 86400;
                                                if ($priceEnd <= $priceStart) $priceEnd += 86400;
                                                if ($s['start_sec'] >= $priceStart && $s['start_sec'] < $priceEnd) {
                                                    $slotRate = (float)$priceBlock['rate'];
                                                    break;
                                                }
                                            }
                                        ?>
                                        <div class="col-4">
                                            <button type="button"
                                                    class="slot-badge slot-select text-center <?php echo $past ? 'bg-secondary-subtle text-secondary' : ($locked ? 'bg-warning-subtle text-warning-emphasis' : ($taken ? 'bg-danger-subtle text-danger-emphasis' : 'bg-success-subtle text-success-emphasis')); ?>"
                                                    data-slot-index="<?php echo (int)$idx; ?>"
                                                    data-slot-start="<?php echo htmlspecialchars($s['start']); ?>"
                                                    data-slot-end="<?php echo htmlspecialchars($s['end']); ?>"
                                                    aria-pressed="false"
                                                    <?php echo $unavailable ? 'disabled' : ''; ?>>
                                                <span class="d-block"><?php echo htmlspecialchars($s['label']); ?></span>
                                                <small><?php echo $past ? 'Đã qua' : ($locked ? 'Bảo trì / tạm khóa' : ($taken ? 'Đã đặt' : formatMoney($slotRate) . ' / giờ')); ?></small>
                                            </button>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                                <div class="mt-3 small text-muted">
                                    Bấm một khung giờ để chọn; bấm khung liền kề để nối thêm giờ. Khung đang diễn ra chỉ đặt được thời gian còn lại; khung đã đặt không thể chọn.
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>

                        <div id="overlapBox" class="alert d-none mb-3">                        </div>

                        <div class="card border mb-4">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                                    <h5 class="fw-bold mb-0">Chọn dịch vụ đi kèm</h5>
                                    <button type="button"
                                            class="btn btn-link btn-sm text-success p-0 text-decoration-none"
                                            data-bs-toggle="collapse"
                                            data-bs-target="#serviceOptions"
                                            aria-expanded="false"
                                            aria-controls="serviceOptions">
                                        Mở ra
                                    </button>
                                </div>
                                <p class="small text-muted mb-3" id="serviceBookingHint">
                                    Có thể chọn nhiều dịch vụ. Đặt theo tháng sẽ tính số lượng đã chọn cho từng buổi.
                                </p>

                                <div class="collapse" id="serviceOptions">
                                    <?php if (empty($services)): ?>
                                        <div class="small text-muted">Hiện chưa có dịch vụ còn hàng để chọn.</div>
                                    <?php else: ?>
                                        <div class="d-flex flex-column gap-2">
                                            <?php
                                                $oldSelectedServices = array_map(
                                                    'strval',
                                                    is_array($old['selected_services'] ?? null) ? $old['selected_services'] : []
                                                );
                                                $oldServiceQuantities = is_array($old['service_quantities'] ?? null)
                                                    ? $old['service_quantities']
                                                    : [];
                                            ?>
                                            <?php foreach ($services as $service): ?>
                                                <?php
                                                    $serviceId = (int)$service['id'];
                                                    $serviceInStock = (int)$service['stock'] > 0;
                                                    $serviceSelected = $serviceInStock
                                                        && in_array((string)$serviceId, $oldSelectedServices, true);
                                                    $serviceQuantity = max(
                                                        1,
                                                        min((int)$service['stock'], (int)($oldServiceQuantities[$serviceId] ?? 1))
                                                    );
                                                ?>
                                                <div class="border rounded p-3">
                                                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                                                        <div class="form-check flex-grow-1">
                                                            <input class="form-check-input service-select"
                                                                   type="checkbox"
                                                                   id="service-<?php echo $serviceId; ?>"
                                                                   name="selected_services[]"
                                                                   value="<?php echo $serviceId; ?>"
                                                                   data-price="<?php echo (float)$service['price']; ?>"
                                                                   data-stock="<?php echo (int)$service['stock']; ?>"
                                                                   <?php echo $serviceInStock ? '' : 'disabled'; ?>
                                                                   <?php echo $serviceSelected ? 'checked' : ''; ?>>
                                                            <label class="form-check-label" for="service-<?php echo $serviceId; ?>">
                                                                <span class="fw-semibold"><?php echo e($service['name']); ?></span>
                                                                <?php if (!$serviceInStock): ?>
                                                                    <span class="badge text-bg-danger ms-1">Hết hàng</span>
                                                                <?php endif; ?>
                                                                <span class="text-success fw-semibold ms-1">
                                                                    <?php echo formatMoney($service['price']); ?> / <?php echo e($service['unit']); ?>
                                                                </span>
                                                                <span class="d-block small text-muted">
                                                                    <?php if ($serviceInStock): ?>
                                                                        Còn <?php echo (int)$service['stock']; ?> <?php echo e($service['unit']); ?>
                                                                    <?php else: ?>
                                                                        Hết hàng
                                                                    <?php endif; ?>
                                                                    <?php if (!empty($service['description'])): ?>
                                                                        · <?php echo e($service['description']); ?>
                                                                    <?php endif; ?>
                                                                </span>
                                                            </label>
                                                        </div>
                                                        <div style="width:110px;">
                                                            <label class="form-label small mb-1" for="service-quantity-<?php echo $serviceId; ?>">Số lượng</label>
                                                            <input class="form-control form-control-sm service-quantity"
                                                                   type="number"
                                                                   id="service-quantity-<?php echo $serviceId; ?>"
                                                                   name="service_quantities[<?php echo $serviceId; ?>]"
                                                                   min="1"
                                                                   max="<?php echo (int)$service['stock']; ?>"
                                                                   value="<?php echo $serviceQuantity; ?>"
                                                                   <?php echo $serviceSelected ? 'required' : ''; ?>
                                                                   <?php echo $serviceSelected ? '' : 'disabled'; ?>>
                                                        </div>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <div class="d-flex justify-content-between align-items-center mt-3 small">
                                    <span class="text-muted">Tiền dịch vụ (mỗi buổi / tổng tháng)</span>
                                    <strong class="text-success" id="serviceTotalDisplay">0 ₫</strong>
                                </div>
                            </div>
                        </div>

                        <div class="row mb-3">
                            <div class="col-6">
                                <label class="form-label" id="quantityLabel">Số giờ thuê</label>
                                <input type="text" id="quantityDisplay" readonly value="0 giờ" class="form-control-plaintext fw-semibold">
                            </div>
                            <div class="col-6 text-end">
                                <label class="form-label">Giá theo khung giờ</label>
                                <div class="small fw-semibold text-success">Thường: <?php echo formatMoney($pitch['price_per_hour']); ?> / giờ</div>
                            </div>
                        </div>

                        <div class="alert alert-success d-flex justify-content-between align-items-center mb-4">
                            <span class="fw-semibold">Thành tiền (ước tính):</span>
                            <span class="fw-bold fs-5" id="totalDisplay"><?php echo formatMoney(0); ?></span>
                        </div>
                        <button type="submit" class="btn btn-success btn-lg w-100 fw-bold">Xác nhận khung giờ</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<footer class="border-top py-4 bg-light mt-5">
    <div class="container text-center text-secondary small">
        © <?php echo date('Y'); ?> Ball247 — Hệ thống đặt sân bóng online
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
<script>
(function(){
    const TODAY = "<?php echo htmlspecialchars($date); ?>";
    const now = new Date();
    const isToday = TODAY === [
        now.getFullYear(),
        String(now.getMonth() + 1).padStart(2, '0'),
        String(now.getDate()).padStart(2, '0')
    ].join('-');
    const earliestStart = new Date(now.getTime());
    earliestStart.setSeconds(0, 0);
    if (now.getTime() > earliestStart.getTime()) earliestStart.setMinutes(earliestStart.getMinutes() + 1);
    const earliestStartSeconds = earliestStart.getHours() * 3600 + earliestStart.getMinutes() * 60;

    document.querySelectorAll('.slot-select').forEach(button => {
        const startSeconds = timeToSec(button.dataset.slotStart);
        const endSeconds = timeToSec(button.dataset.slotEnd);
        if (isToday && endSeconds !== null && endSeconds <= earliestStartSeconds) {
            button.disabled = true;
            button.className = 'slot-badge slot-select text-center bg-secondary-subtle text-secondary';
            button.innerHTML = '<span class="d-block">' + button.dataset.slotStart + ' - ' + button.dataset.slotEnd + '</span><small>Đã qua</small>';
            button.setAttribute('aria-pressed', 'false');
        } else if (!button.disabled && isToday
            && startSeconds < earliestStartSeconds && endSeconds > earliestStartSeconds) {
            button.innerHTML = '<span class="d-block">' + button.dataset.slotStart + ' - ' + button.dataset.slotEnd
                + '</span><small>Đặt từ ' + getEarliestStartTime() + '</small>';
        }
    });

    const HOURLY_RATE = <?php echo json_encode((float)$pitch['price_per_hour']); ?>;
    const SLOT_RATES = <?php echo json_encode(array_map(static function ($row) {
        return [
            'start' => substr($row['start_time'], 0, 5),
            'end' => substr($row['end_time'], 0, 5),
            'weekdayRate' => (float)$row['weekday_price'],
            'weekendRate' => (float)$row['weekend_price'],
        ];
    }, $timePrices)); ?>;
    const PITCH_ID       = <?php echo (int)$pitch['id']; ?>;
    const BOOKING_DATE   = "<?php echo htmlspecialchars($date); ?>";
    const OPENING_TIME   = "<?php echo htmlspecialchars($openingTime); ?>";
    const CHECK_URL      = "<?php echo route('pitches/check-overlap'); ?>";

    const startEl   = document.getElementById('start_time');
    const endEl     = document.getElementById('end_time');
    const totalEl   = document.getElementById('totalDisplay');
    const serviceTotalEl = document.getElementById('serviceTotalDisplay');
    const overlapEl = document.getElementById('overlapBox');
    const form      = document.getElementById('bookingForm');
    let fixedOverlapValid = true;
    const modeEl    = document.getElementById('booking_mode');
    const startDateEl = document.getElementById('booking_start_date');
    const monthlyRangeEl = document.getElementById('monthlyRangePreview');
    const monthlyFields = document.getElementById('monthlyFields');
    const weekdayFields = document.getElementById('weekdayFields');
    const weekdaySlotTable = document.getElementById('weekdaySlotTable');
    const regularTimeFields = document.getElementById('regularTimeFields');
    const weekdaySlotError = document.getElementById('weekdaySlotError');
    const weekdayInputs = [...document.querySelectorAll('.booking-weekday')];
    const weekdaySlotRows = [...document.querySelectorAll('.weekday-slot-row')];
    const weekdaySlotInputs = [...document.querySelectorAll('.booking-weekday-slot')];
    const quantityLabel = document.getElementById('quantityLabel');
    const quantityEl = document.getElementById('quantityDisplay');
    const slotButtons = [...document.querySelectorAll('.slot-select:not(:disabled)')];
    const serviceInputs = Array.from(document.querySelectorAll('.service-select'));
    const serviceQuantityInputs = Array.from(document.querySelectorAll('.service-quantity'));
    const statusViewForm = document.getElementById('statusViewForm');
    const statusViewDate = document.getElementById('statusViewDate');

    function addStatusViewHidden(name, value){
        if(value === null || value === undefined) return;
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = name;
        input.value = String(value);
        statusViewForm.appendChild(input);
    }

    if(statusViewForm){
        statusViewForm.addEventListener('submit', function(){
            addStatusViewHidden('booking_mode', modeEl.value);
            if(modeEl.value !== 'single'){
                addStatusViewHidden('booking_start_date', startDateEl.value);
            }
            selectedWeekdays().forEach(function(weekday){
                addStatusViewHidden('booking_weekdays[]', weekday);
            });
            weekdaySlotInputs
                .filter(input => input.checked)
                .forEach(input => {
                    addStatusViewHidden(
                        'booking_weekday_slots[' + input.dataset.weekday + '][]',
                        input.value
                    );
                });
        });
    }

    if(statusViewDate){
        statusViewDate.addEventListener('change', function(){
            if(modeEl.value !== 'single' && statusViewDate.value){
                startDateEl.value = statusViewDate.value;
                startDateEl.dispatchEvent(new Event('change', {bubbles: true}));
            }
        });
    }

    function fmtMoney(n){
        return n.toLocaleString('vi-VN') + ' ₫';
    }
    function timeToSec(t){
        if(!t) return null;
        const [h,m] = t.split(':').map(Number);
        return h*3600 + m*60;
    }
    function getEarliestStartTime(){
        const now = new Date();
        const earliest = new Date(now.getTime());
        earliest.setSeconds(0, 0);
        if(now.getTime() > earliest.getTime()) earliest.setMinutes(earliest.getMinutes() + 1);
        return String(earliest.getHours()).padStart(2, '0') + ':'
            + String(earliest.getMinutes()).padStart(2, '0');
    }
    function updateStartMinimum(){
        let minimum = OPENING_TIME.slice(0, 5);
        if(modeEl.value === 'single' && isToday){
            const earliest = getEarliestStartTime();
            if(earliest > minimum) minimum = earliest;
        }
        startEl.min = minimum;
    }

    function priceForPeriod(start, end, date = BOOKING_DATE){
        let startSeconds = timeToSec(start);
        let endSeconds = timeToSec(end);
        const openingSeconds = timeToSec(OPENING_TIME);
        const [year, month, day] = date.split('-').map(Number);
        const weekday = new Date(year, month - 1, day).getDay();
        const isWeekend = weekday === 0 || weekday === 6;
        if (startSeconds !== null && startSeconds < openingSeconds) {
            startSeconds += 86400;
        }
        if (endSeconds === 0 && startSeconds > 0) {
            endSeconds = 86400;
        }
        if (startSeconds === null || endSeconds === null) {
            return 0;
        }
        if (endSeconds <= startSeconds) {
            endSeconds += 86400;
        }
        let total = 0;
        SLOT_RATES.forEach(function (slot) {
            let slotStart = timeToSec(slot.start);
            let slotEnd = timeToSec(slot.end);
            if (slotEnd === 0 && slotStart > 0) {
                slotEnd = 86400;
            }
            if (slotStart < openingSeconds) slotStart += 86400;
            if (slotEnd <= slotStart) slotEnd += 86400;
            const overlapStart = Math.max(startSeconds, slotStart);
            const overlapEnd = Math.min(endSeconds, slotEnd);
            if (overlapEnd > overlapStart) {
                const rate = isWeekend ? slot.weekendRate : slot.weekdayRate;
                total += ((overlapEnd - overlapStart) / 3600) * Number(rate);
            }
        });
        if (total === 0) {
            total = ((endSeconds - startSeconds) / 3600) * HOURLY_RATE;
        }
        return Math.round(total);
    }

    function syncSlotButtons(){
        const selectedStart = timeToSec(startEl.value);
        const selectedEnd = timeToSec(endEl.value);
        slotButtons.forEach(button => {
            const slotStart = timeToSec(button.dataset.slotStart);
            const slotEnd = timeToSec(button.dataset.slotEnd);
            const selected = selectedStart !== null && selectedEnd !== null
                && slotStart < selectedEnd && slotEnd > selectedStart;
            button.classList.toggle('is-selected', selected);
            button.classList.toggle(
                'is-selected-range-start',
                selected && slotStart === selectedStart
            );
            button.classList.toggle(
                'is-selected-range-end',
                selected && slotEnd === selectedEnd
            );
            button.setAttribute('aria-pressed', selected ? 'true' : 'false');
        });
    }

    function selectSlot(button){
        const slotStart = timeToSec(button.dataset.slotStart);
        const slotEnd = timeToSec(button.dataset.slotEnd);
        const selectedStart = timeToSec(startEl.value);
        const selectedEnd = timeToSec(endEl.value);
        const earliestStartTime = isToday ? getEarliestStartTime() : '';
        const earliestStartSec = earliestStartTime ? timeToSec(earliestStartTime) : null;
        const isLateSlot = isToday && slotStart < earliestStartSec && slotEnd > earliestStartSec;

        const selectedLateSlot = isLateSlot && selectedStart === earliestStartSec && selectedEnd === slotEnd;
        if((selectedStart === slotStart && selectedEnd === slotEnd) || selectedLateSlot){
            startEl.value = '';
            endEl.value = '';
            overlapEl.classList.add('d-none');
            syncSlotButtons();
            recalc();
            return;
        }

        if(isToday && slotEnd <= earliestStartSec){
            overlapEl.className = 'alert alert-warning mb-3';
            overlapEl.textContent = 'Khung giờ này đã qua, vui lòng chọn khung giờ còn thời gian.';
            overlapEl.classList.remove('d-none');
            return;
        }
        if(isLateSlot && modeEl.value !== 'single'){
            overlapEl.className = 'alert alert-warning mb-3';
            overlapEl.textContent = 'Khung giờ đang diễn ra chỉ áp dụng cho đặt một lần.';
            overlapEl.classList.remove('d-none');
            return;
        }

        if(selectedStart !== null && selectedEnd !== null && selectedEnd > selectedStart
            && (slotStart === selectedEnd || slotEnd === selectedStart)){
            startEl.value = slotEnd === selectedStart
                ? (isLateSlot ? earliestStartTime : button.dataset.slotStart)
                : startEl.value;
            endEl.value = slotStart === selectedEnd ? button.dataset.slotEnd : endEl.value;
        }else if(isLateSlot){
            startEl.value = earliestStartTime;
            endEl.value = button.dataset.slotEnd;
        }else{
            startEl.value = button.dataset.slotStart;
            endEl.value = button.dataset.slotEnd;
        }
        syncSlotButtons();
        recalc();
        checkOverlap();
    }

    const MONTHLY_DAYS = 30;
    const WEEKDAY_LABELS = ['Chủ nhật', 'Thứ 2', 'Thứ 3', 'Thứ 4', 'Thứ 5', 'Thứ 6', 'Thứ 7'];
    function selectedWeekdays(){
        return weekdayInputs.filter(input => input.checked).map(input => Number(input.value));
    }
    function selectedWeekdayRanges(){
        const ranges = {};
        let error = '';
        selectedWeekdays().forEach(function(weekday){
            const selected = weekdaySlotInputs
                .filter(input => Number(input.dataset.weekday) === weekday && input.checked)
                .sort((a, b) => Number(a.value) - Number(b.value));
            if(!selected.length){
                error = 'Chọn ít nhất một khung giờ cho mỗi thứ đã chọn.';
                return;
            }
            for(let i = 1; i < selected.length; i++){
                if(Number(selected[i - 1].dataset.endSec) !== Number(selected[i].dataset.startSec)){
                    error = 'Các khung giờ được chọn trong cùng một thứ phải liền nhau.';
                    return;
                }
            }
            ranges[weekday] = {
                start: selected[0].dataset.start,
                end: selected[selected.length - 1].dataset.end,
            };
        });
        return {ranges: ranges, error: error};
    }
    function syncWeekdaySlotRows(){
        const isWeekdayMonthly = modeEl.value === 'monthly_weekdays';
        weekdaySlotTable.classList.toggle('d-none', !isWeekdayMonthly);
        weekdaySlotRows.forEach(row => {
            const weekday = Number(row.dataset.weekdaySlotRow);
            const enabled = isWeekdayMonthly && selectedWeekdays().includes(weekday);
            row.classList.toggle('d-none', !enabled);
            weekdaySlotInputs
                .filter(input => Number(input.dataset.weekday) === weekday)
                .forEach(input => {
                    input.disabled = !enabled || input.dataset.unavailable === '1';
                    if (input.disabled) input.checked = false;
                });
        });
        const selection = selectedWeekdayRanges();
        weekdaySlotError.textContent = selection.error;
        weekdaySlotError.classList.toggle('d-none', !selection.error || !isWeekdayMonthly);
    }
    function monthlyDates(){
        if(!startDateEl.value) return [];
        const parts = startDateEl.value.split('-').map(Number);
        if(parts.length !== 3 || parts.some(isNaN)) return [];
        const dates = [];
        if(modeEl.value === 'monthly_weekdays'){
            const weekdays = selectedWeekdays();
            const date = new Date(parts[0], parts[1] - 1, parts[2]);
            while(date.getMonth() === parts[1] - 1){
                const weekday = date.getDay() || 7;
                if(weekdays.includes(weekday)) dates.push(new Date(date));
                date.setDate(date.getDate() + 1);
            }
        }else{
            for(let i = 0; i < MONTHLY_DAYS; i++){
                dates.push(new Date(parts[0], parts[1] - 1, parts[2] + i));
            }
        }
        return dates;
    }
    function validMonthlyDates(){
        const dates = monthlyDates();
        if(!dates.length) return [];
        const today = new Date();
        today.setHours(0, 0, 0, 0);
        const nowSec = new Date().getHours() * 3600 + new Date().getMinutes() * 60;
        const weekdayRanges = modeEl.value === 'monthly_weekdays'
            ? selectedWeekdayRanges().ranges
            : null;
        return dates.filter(function(d){
            if(d < today) return false;
            if(d.getTime() === today.getTime()){
                const weekday = d.getDay() || 7;
                const startTime = modeEl.value === 'monthly_weekdays'
                    ? weekdayRanges[weekday] && weekdayRanges[weekday].start
                    : startEl.value;
                if(timeToSec(startTime) !== null && timeToSec(startTime) <= nowSec){
                    return false;
                }
            }
            return true;
        });
    }
    function monthlyOccurrenceCount(){ return validMonthlyDates().length; }
    function fmtDate(d){
        return String(d.getDate()).padStart(2,'0') + '/'
            + String(d.getMonth() + 1).padStart(2,'0') + '/' + d.getFullYear();
    }
    function updateMonthlyRangePreview(){
        if(modeEl.value === 'single'){ monthlyRangeEl.textContent = ''; return; }
        const dates = monthlyDates();
        if(!dates.length){
            monthlyRangeEl.textContent = modeEl.value === 'monthly_weekdays'
                ? 'Chọn ít nhất một ngày trong tuần để xem số buổi.'
                : '';
            return;
        }
        const startParts = startDateEl.value.split('-').map(Number);
        const rangeEnd = modeEl.value === 'monthly_weekdays'
            ? new Date(startParts[0], startParts[1], 0)
            : dates[dates.length - 1];
        if(modeEl.value === 'monthly_weekdays'){
            const selectedLabels = selectedWeekdays().map(day => WEEKDAY_LABELS[day % 7]);
            monthlyRangeEl.textContent = 'Lịch lặp: ' + (selectedLabels.join(', ') || 'chưa chọn thứ')
                + ' · ' + fmtDate(new Date(startParts[0], startParts[1] - 1, startParts[2]))
                + ' → ' + fmtDate(rangeEnd) + ' (' + monthlyOccurrenceCount() + ' buổi)';
        }else{
            monthlyRangeEl.textContent = 'Thời gian giữ sân: ' + fmtDate(dates[0]) + ' → '
                + fmtDate(dates[dates.length - 1]) + ' (' + MONTHLY_DAYS + ' ngày)';
        }
    }

    function selectedServicesTotal(){
        return serviceInputs.reduce((total, checkbox) => {
            if(!checkbox.checked) return total;
            const quantityInput = document.getElementById('service-quantity-' + checkbox.value);
            const quantity = Math.max(1, Number(quantityInput.value) || 1);
            return total + Number(checkbox.dataset.price) * quantity;
        }, 0);
    }

    function recalc(){
        const isMonthly = modeEl.value !== 'single';
        const sessions = isMonthly ? monthlyOccurrenceCount() : 1;
        const serviceTotal = selectedServicesTotal() * sessions;
        serviceTotalEl.textContent = fmtMoney(serviceTotal);
        if(modeEl.value === 'monthly_weekdays'){
            const selection = selectedWeekdayRanges();
            weekdaySlotError.textContent = selection.error;
            weekdaySlotError.classList.toggle('d-none', !selection.error);
            quantityEl.value = sessions + ' buổi';
            if(selection.error || !selectedWeekdays().length){
                totalEl.textContent = fmtMoney(0);
                return {hours: null, sessions: sessions};
            }
            const perSessionServices = selectedServicesTotal();
            const total = validMonthlyDates().reduce((sum, date) => {
                const weekday = date.getDay() || 7;
                const range = selection.ranges[weekday];
                if(!range) return sum;
                const bookingDate = date.getFullYear() + '-'
                    + String(date.getMonth() + 1).padStart(2, '0') + '-'
                    + String(date.getDate()).padStart(2, '0');
                return sum + priceForPeriod(range.start, range.end, bookingDate) + perSessionServices;
            }, 0);
            totalEl.textContent = fmtMoney(total);
            return {hours: 0, sessions: sessions};
        }
        const s = timeToSec(startEl.value);
        const e = timeToSec(endEl.value);
        if(s === null || e === null || e <= s){
            quantityEl.value = isMonthly
                ? sessions + (modeEl.value === 'monthly_weekdays' ? ' buổi' : ' ngày')
                : '0 giờ';
            totalEl.textContent = fmtMoney(0);
            return {hours: null, sessions: sessions};
        }
        const hours = (e - s) / 3600;
        quantityEl.value = isMonthly
            ? sessions + (modeEl.value === 'monthly_weekdays' ? ' buổi' : ' ngày')
            : hours.toFixed(2).replace(/\.?0+$/,'') + ' giờ';
        const perSessionServices = selectedServicesTotal();
        const total = isMonthly
            ? validMonthlyDates().reduce((sum, date) => {
                const bookingDate = date.getFullYear() + '-'
                    + String(date.getMonth() + 1).padStart(2, '0') + '-'
                    + String(date.getDate()).padStart(2, '0');
                return sum + priceForPeriod(startEl.value, endEl.value, bookingDate) + perSessionServices;
            }, 0)
            : priceForPeriod(startEl.value, endEl.value) + perSessionServices;
        totalEl.textContent = fmtMoney(total);
        return {hours: hours, sessions: sessions};
    }

    async function checkOverlap(){
        if(modeEl.value !== 'single'){
            const occurrences = [];
            const dates = validMonthlyDates();
            if(modeEl.value === 'monthly_weekdays'){
                const selection = selectedWeekdayRanges();
                if(selection.error || !dates.length){
                    fixedOverlapValid = false;
                    overlapEl.className = 'alert alert-danger mb-3';
                    overlapEl.textContent = 'Bạn có thể chọn khung giờ khác hoặc chuyển sang đặt sân theo ngày.';
                    overlapEl.classList.remove('d-none');
                    return false;
                }
                dates.forEach(function(date){
                    const weekday = date.getDay() || 7;
                    const range = selection.ranges[weekday];
                    if(range){
                        const dateText = date.getFullYear() + '-'
                            + String(date.getMonth() + 1).padStart(2, '0') + '-'
                            + String(date.getDate()).padStart(2, '0');
                        occurrences.push({
                            date: dateText,
                            start_time: range.start + ':00',
                            end_time: range.end + ':00',
                        });
                    }
                });
            }else{
                if(!startEl.value || !endEl.value || !dates.length){
                    fixedOverlapValid = false;
                    overlapEl.className = 'alert alert-danger mb-3';
                    overlapEl.textContent = 'Vui lòng chọn ngày bắt đầu và khung giờ trước khi đặt lịch cố định.';
                    overlapEl.classList.remove('d-none');
                    return false;
                }
                dates.forEach(function(date){
                    const dateText = date.getFullYear() + '-'
                        + String(date.getMonth() + 1).padStart(2, '0') + '-'
                        + String(date.getDate()).padStart(2, '0');
                    occurrences.push({
                        date: dateText,
                        start_time: startEl.value + ':00',
                        end_time: endEl.value + ':00',
                    });
                });
            }

            const params = new URLSearchParams({
                pitch_id: PITCH_ID,
                court_number: <?php echo (int)$courtNumber; ?>,
                occurrences: JSON.stringify(occurrences),
            });
            try{
                const r = await fetch(CHECK_URL + '?' + params.toString());
                const j = await r.json();
                if(j.ok){
                    fixedOverlapValid = true;
                    overlapEl.className = 'alert alert-success mb-3';
                    overlapEl.textContent = '✓ Tất cả buổi trong lịch cố định đều trống';
                    overlapEl.classList.remove('d-none');
                    return true;
                }
                fixedOverlapValid = false;
                overlapEl.className = 'alert alert-danger mb-3';
                overlapEl.textContent = '✗ ' + (j.message || 'Bạn có thể chọn khung giờ khác hoặc chuyển sang đặt sân theo ngày.');
                if(j.conflict_date){
                    overlapEl.textContent += ' Ngày trùng: ' + j.conflict_date.split('-').reverse().join('/');
                }
                overlapEl.classList.remove('d-none');
                return false;
            }catch(err){
                fixedOverlapValid = false;
                overlapEl.className = 'alert alert-danger mb-3';
                overlapEl.textContent = 'Không thể kiểm tra lịch cố định. Vui lòng thử lại.';
                overlapEl.classList.remove('d-none');
                return false;
            }
        }
        if(isToday && startEl.value && endEl.value){
            const selectedStart = timeToSec(startEl.value);
            const selectedEnd = timeToSec(endEl.value);
            const earliestStartTime = getEarliestStartTime();
            const earliestStartSec = timeToSec(earliestStartTime);
            const currentHourStart = Math.floor(earliestStartSec / 3600) * 3600;
            if(selectedStart !== null && selectedStart < earliestStartSec && selectedEnd > earliestStartSec){
                if(selectedStart < currentHourStart){
                    overlapEl.className = 'alert alert-warning mb-3';
                    overlapEl.textContent = 'Khung giờ đã bắt đầu từ trước. Vui lòng tải lại lịch và chọn thời gian còn lại.';
                    overlapEl.classList.remove('d-none');
                    return false;
                }
                startEl.value = earliestStartTime;
            }
        }
        if(!startEl.value || !endEl.value){ overlapEl.classList.add('d-none'); return true; }
        const calculation = recalc();
        if(calculation.hours === null){
            overlapEl.className = 'alert alert-warning mb-3';
            overlapEl.textContent = 'Vui lòng chọn Giờ bắt đầu < Giờ kết thúc';
            overlapEl.classList.remove('d-none');
            return false;
        }
        const params = new URLSearchParams({
            pitch_id: PITCH_ID,
            booking_date: BOOKING_DATE,
            court_number: <?php echo (int)$courtNumber; ?>,
            start_time: startEl.value + ':00',
            end_time: endEl.value + ':00',
        });
        try{
            const r = await fetch(CHECK_URL + '?' + params.toString());
            const j = await r.json();
            if(j.ok){
                overlapEl.className = 'alert alert-success mb-3';
                overlapEl.textContent = '✓ Khung giờ này trống, bạn có thể đặt sân';
                overlapEl.classList.remove('d-none');
                return true;
            }else{
                overlapEl.className = 'alert alert-danger mb-3';
                let txt = j.message || 'Khung giờ này đã được đặt';
                if(j.booking){
                    txt += ' (trùng với khách ' + (j.booking.customer_name||'') + ' ' + (j.booking.start_time||'').slice(0,5) + '-' + (j.booking.end_time||'').slice(0,5) + ')';
                }
                overlapEl.textContent = '✗ ' + txt;
                overlapEl.classList.remove('d-none');
                return false;
            }
        }catch(err){
            overlapEl.classList.add('d-none');
            return true;
        }
    }

    function updateMode(){
        const isMonthly = modeEl.value !== 'single';
        const isWeekdayMonthly = modeEl.value === 'monthly_weekdays';
        document.getElementById('dailyAvailabilityTable').classList.toggle('d-none', isWeekdayMonthly);
        monthlyFields.classList.toggle('d-none', !isMonthly);
        document.getElementById('dailyMonthlyHint').classList.toggle('d-none', isWeekdayMonthly);
        startDateEl.disabled = !isMonthly;
        startDateEl.required = isMonthly;
        weekdayFields.classList.toggle('d-none', !isWeekdayMonthly);
        weekdayFields.disabled = !isWeekdayMonthly;
        regularTimeFields.classList.toggle('d-none', isWeekdayMonthly);
        startEl.disabled = isWeekdayMonthly;
        endEl.disabled = isWeekdayMonthly;
        startEl.required = !isWeekdayMonthly;
        endEl.required = !isWeekdayMonthly;
        syncWeekdaySlotRows();
        updateStartMinimum();
        quantityLabel.textContent = isMonthly
            ? (isWeekdayMonthly ? 'Số buổi đặt' : 'Số ngày đặt')
            : 'Số giờ thuê';
        updateMonthlyRangePreview();
        recalc();
        checkOverlap();
    }

    serviceInputs.forEach(checkbox => {
        checkbox.addEventListener('change', function(){
            const quantityInput = document.getElementById('service-quantity-' + checkbox.value);
            quantityInput.disabled = !checkbox.checked;
            quantityInput.required = checkbox.checked;
            recalc();
        });
    });
    serviceQuantityInputs.forEach(input => {
        input.addEventListener('input', recalc);
        input.addEventListener('change', function(){
            const max = Number(input.max);
            const value = Number(input.value);
            if(value < 1) input.value = '1';
            if(value > max) input.value = String(max);
            recalc();
        });
    });

    startEl.addEventListener('input', function(){
        if(endEl.value && startEl.value >= endEl.value){
            const s = startEl.value;
            if(s){
                const [h,m] = s.split(':').map(Number);
                const nh = Math.min(h+1, 23);
                endEl.value = String(nh).padStart(2,'0') + ':' + String(m).padStart(2,'0');
            }
        }
        syncSlotButtons();
        recalc(); checkOverlap();
    });
    endEl.addEventListener('input', function(){ syncSlotButtons(); recalc(); checkOverlap(); });
    slotButtons.forEach(button => button.addEventListener('click', () => selectSlot(button)));
    modeEl.addEventListener('change', updateMode);
    startDateEl.addEventListener('change', function(){ updateMonthlyRangePreview(); recalc(); checkOverlap(); });
    weekdayInputs.forEach(input => input.addEventListener('change', function(){
        syncWeekdaySlotRows();
        updateMonthlyRangePreview();
        recalc();
        checkOverlap();
    }));
    weekdaySlotInputs.forEach(input => input.addEventListener('change', function(){
        syncWeekdaySlotRows();
        updateMonthlyRangePreview();
        recalc();
        checkOverlap();
    }));
    form.addEventListener('submit', async function(event){
        if(modeEl.value !== 'single'){
            event.preventDefault();
            const valid = await checkOverlap();
            if(valid){
                fixedOverlapValid = true;
                form.submit();
                return;
            }
            overlapEl.scrollIntoView({behavior: 'smooth', block: 'center'});
        }
    });
    syncSlotButtons();
    updateMode();

    const savePitchBtn = document.querySelector('.save-pitch-btn');
    const sharePitchBtn = document.querySelector('.share-pitch-btn');

    if (savePitchBtn) {
        const key = 'saved_pitches';
        const pitchId = String(savePitchBtn.dataset.pitchId || PITCH_ID);
        const saved = JSON.parse(localStorage.getItem(key) || '[]');
        const isSaved = saved.includes(pitchId);
        const label = savePitchBtn.querySelector('.label') || savePitchBtn;
        const icon = savePitchBtn.querySelector('.icon') || savePitchBtn;
        if (isSaved) {
            savePitchBtn.classList.add('btn-success', 'text-white');
            savePitchBtn.classList.remove('btn-outline-success');
            label.textContent = 'Đã lưu';
            icon.textContent = '♥';
        }
        savePitchBtn.addEventListener('click', function(){
            const list = JSON.parse(localStorage.getItem(key) || '[]');
            const exists = list.includes(pitchId);
            const next = exists ? list.filter(id => id !== pitchId) : [...list, pitchId];
            localStorage.setItem(key, JSON.stringify(next));
            const nowSaved = next.includes(pitchId);
            savePitchBtn.classList.toggle('btn-success', nowSaved);
            savePitchBtn.classList.toggle('text-white', nowSaved);
            savePitchBtn.classList.toggle('btn-outline-success', !nowSaved);
            label.textContent = nowSaved ? 'Đã lưu' : 'Lưu sân';
            icon.textContent = nowSaved ? '♥' : '♡';
        });
    }

    if (sharePitchBtn) {
        sharePitchBtn.addEventListener('click', async function(){
            const shareUrl = window.location.href;
            const shareText = 'Xem sân ' + <?php echo json_encode($pitch['name'] ?? 'Sân bóng'); ?> + ' tại ' + shareUrl;
            try {
                if (navigator.share) {
                    await navigator.share({
                        title: <?php echo json_encode($pitch['name'] ?? 'Sân bóng'); ?>,
                        text: 'Xem sân bóng này',
                        url: shareUrl
                    });
                    return;
                }
                if (navigator.clipboard && window.isSecureContext) {
                    await navigator.clipboard.writeText(shareUrl);
                    alert('Đã sao chép liên kết sân bóng vào clipboard.');
                    return;
                }
                window.prompt('Chia sẻ liên kết sân bóng', shareUrl);
            } catch (error) {
                console.log('Share cancelled', error);
            }
        });
    }

})();
</script>
<script src="<?php echo route('site-sync'); ?>" defer></script>
</body>
</html>
