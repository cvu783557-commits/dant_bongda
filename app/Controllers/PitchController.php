<?php

namespace App\Controllers;

use App\Controller;
use App\Models\Pitch;
use App\Models\PitchMerge;
use App\Models\PitchMergeRequest;
use App\Models\Booking;
use App\Models\BookingService;
use App\Models\Customer;
use App\Models\CancellationRequest;
use App\Models\Notification;
use App\Models\PitchRating;
use App\Models\TimeSlot;
use App\Models\PitchLock;
use App\Models\Service;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Services\Vnpay;
use App\Services\BookingNotifier;
use App\Services\EmailVerificationService;
use Rakit\Validation\Validator;

class PitchController extends Controller
{
    private const CHECKOUT_TTL_SECONDS = 300;
    // Số ngày cố định cho gói "Đặt cố định theo tháng" (đủ 30 ngày liên tiếp kể từ ngày bắt đầu).
    private const MONTHLY_BOOKING_DAYS = 30;
    private const WEEKDAY_LABELS = [
        1 => 'Thứ 2',
        2 => 'Thứ 3',
        3 => 'Thứ 4',
        4 => 'Thứ 5',
        5 => 'Thứ 6',
        6 => 'Thứ 7',
        7 => 'Chủ nhật',
    ];

    protected $pitch;
    protected $pitchMerge;
    protected $pitchMergeRequest;
    protected $booking;
    protected $bookingService;
    protected $pitchLock;
    protected $service;
    protected $serviceRequest;
    protected $customer;
    protected $cancellationRequest;
    protected $notification;
    protected $pitchRating;
    protected $timeSlot;
    protected $user;
    protected $validator;

    public function __construct()
    {
        $this->pitch     = new Pitch();
        $this->pitchMerge = new PitchMerge();
        $this->pitchMergeRequest = new PitchMergeRequest();
        $this->booking   = new Booking();
        $this->bookingService = new BookingService();
        $this->pitchLock = new PitchLock();
        $this->service   = new Service();
        $this->serviceRequest = new ServiceRequest();
        $this->customer  = new Customer();
        $this->cancellationRequest = new CancellationRequest();
        $this->notification = new Notification();
        $this->pitchRating = new PitchRating();
        $this->timeSlot = new TimeSlot();
        $this->user      = new User();
        $this->validator = new Validator();
    }

    public function bookMatchedMergeRequest($id)
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $currentUser = $this->user->getActiveUser();
        if (!$currentUser || ($currentUser['role'] ?? '') !== 'USER') {
            setFlash('error', 'Vui lòng đăng nhập tài khoản khách hàng để đặt sân 11.');
            redirect('login');
            return;
        }
        if (!$this->user->isEmailVerified((int)$currentUser['id'])) {
            setFlash('error', 'Bạn cần xác thực email trong trang Thông tin tài khoản trước khi đặt sân.');
            redirect('my-account');
            return;
        }
        if (!isValidCsrfToken($_POST['_csrf_token'] ?? null)) {
            setFlash('error', 'Phiên làm việc không hợp lệ hoặc đã hết hạn. Vui lòng thử lại.');
            redirect('pitches/book-11');
            return;
        }

        $request = null;
        foreach ($this->pitchMergeRequest->forUser((int)$currentUser['id']) as $userRequest) {
            if ((int)$userRequest['id'] === (int)$id) {
                $request = $userRequest;
                break;
            }
        }
        if (!$request || $request['status'] !== 'matched' || empty($request['merged_pitch_id'])) {
            setFlash('error', 'Yêu cầu ghép sân không tồn tại hoặc chưa được ghép.');
            redirect('pitches/book-11');
            return;
        }

        $merge = $this->pitchMerge->findActiveByPitchAndDate(
            (int)$request['merged_pitch_id'],
            (string)$request['merge_date']
        );
        if (!$merge || (int)($merge['reserved_for_user_id'] ?? 0) !== (int)$currentUser['id']) {
            setFlash('error', 'Lịch ghép sân không còn hiệu lực hoặc không dành cho tài khoản của bạn.');
            redirect('pitches/book-11');
            return;
        }
        if ($request['booking_id']) {
            $booking = $this->booking->find((int)$request['booking_id']);
            if (!$booking
                || (int)$booking['created_by'] !== (int)$currentUser['id']
                || (int)$booking['pitch_id'] !== (int)$request['merged_pitch_id']) {
                setFlash('error', 'Không thể xác minh đơn đặt sân của yêu cầu này.');
                redirect('my-bookings');
                return;
            }

            if ($booking['status'] === Booking::STATUS_PENDING
                && $booking['payment_status'] === Booking::PAY_UNPAID) {
                foreach ($_SESSION['booking_payment_checkouts'] ?? [] as $token => $checkout) {
                    if (is_array($checkout)
                        && (int)($checkout['user_id'] ?? 0) === (int)$currentUser['id']
                        && (int)($checkout['booking_id'] ?? 0) === (int)$request['booking_id']
                        && (int)($checkout['created_at'] ?? 0) >= time() - self::CHECKOUT_TTL_SECONDS) {
                        redirect('bookings/payment/' . $token);
                        return;
                    }
                }

                $checkoutToken = $this->createPaymentCheckoutToken(
                    $this->singleBookingPaymentCheckout($booking, (int)$currentUser['id'])
                );
                redirect('bookings/payment/' . $checkoutToken);
                return;
            }

            setFlash(
                'error',
                'Đơn đặt sân #' . (int)$request['booking_id']
                . ' không còn ở trạng thái chờ thanh toán. Vui lòng kiểm tra Lịch sử đặt sân.'
            );
            redirect('my-bookings');
            return;
        }

        if ($merge['merge_date'] < date('Y-m-d')
            || ($merge['merge_date'] === date('Y-m-d') && $merge['start_time'] <= date('H:i:s'))) {
            setFlash('error', 'Khung giờ yêu cầu đã bắt đầu hoặc đã qua.');
            redirect('pitches/book-11');
            return;
        }

        $pitch = $this->pitch->find((int)$merge['merged_pitch_id']);
        if (!$pitch || $pitch['status'] !== 'active' || empty($pitch['is_merged'])) {
            setFlash('error', 'Sân ghép không còn nhận đặt.');
            redirect('pitches/book-11');
            return;
        }

        $startTime = substr((string)$merge['start_time'], 0, 8);
        $endTime = substr((string)$merge['end_time'], 0, 8);
        $total = max(0, round($this->calculatePitchPeriodPrice(
            (int)$pitch['id'],
            $startTime,
            $endTime,
            (string)$merge['merge_date'],
            (float)$pitch['price_per_hour']
        ), 0));
        $deposit = max(1, (int)ceil($total * 0.30));
        if ($deposit < 5000) {
            setFlash('error', 'Tiền đặt cọc qua VNPay phải từ 5.000 ₫ trở lên.');
            redirect('pitches/book-11');
            return;
        }

        $customer = $this->customer->findOrCreate(
            trim((string)$request['customer_name']),
            trim((string)$request['customer_phone']),
            trim((string)($request['customer_email'] ?? ''))
        );
        $result = $this->booking->create([
            'customer_id' => (int)$customer['id'],
            'pitch_id' => (int)$pitch['id'],
            'court_number' => 1,
            'booking_date' => $merge['merge_date'],
            'start_time' => $startTime,
            'end_time' => $endTime,
            'total_price' => $total,
            'deposit' => $deposit,
            'paid_amount' => 0,
            'payment_method' => 'vnpay',
            'payment_status' => Booking::PAY_UNPAID,
            'status' => Booking::STATUS_PENDING,
            'note' => trim((string)($request['note'] ?? '')),
            'created_by' => (int)$currentUser['id'],
        ]);
        if (!$result['success']) {
            setFlash('error', $result['error'] ?? 'Đặt sân không thành công.');
            redirect('pitches/book-11');
            return;
        }

        $bookingId = (int)$result['id'];
        $this->sendBookingCreatedNotification($bookingId);
        $booking = $this->booking->find($bookingId);
        if (!$booking) {
            error_log('Unable to load new merged booking #' . $bookingId . ' for payment checkout.');
            setFlash('error', 'Đơn đã được tạo nhưng không thể mở thanh toán. Vui lòng thử lại từ yêu cầu ghép sân.');
            redirect('pitches/book-11');
            return;
        }
        $checkoutToken = $this->createPaymentCheckoutToken(
            $this->singleBookingPaymentCheckout($booking, (int)$currentUser['id'])
        );
        redirect('bookings/payment/' . $checkoutToken);
    }

    private function singleBookingPaymentCheckout(array $booking, int $userId): array
    {
        return [
            'user_id' => $userId,
            'booking_id' => (int)$booking['id'],
            'series_id' => null,
            'booking_ids' => [(int)$booking['id']],
            'pitch_id' => (int)$booking['pitch_id'],
            'court_number' => (int)($booking['court_number'] ?? 1),
            'booking_date' => $booking['booking_date'],
            'booking_month' => null,
            'booking_end_date' => null,
            'recurrence_type' => 'daily_30',
            'booking_weekday_labels' => [],
            'booking_weekday_time_labels' => [],
            'start_time' => substr((string)$booking['start_time'], 0, 5),
            'end_time' => substr((string)$booking['end_time'], 0, 5),
            'booking_count' => 1,
            'total_price' => (float)$booking['total_price'],
            'deposit' => (float)$booking['deposit'],
        ];
    }

    public function index()
    {
        $date = $_GET['date'] ?? date('Y-m-d');
        $dateParts = is_string($date) ? explode('-', $date) : [];
        $dateValid = count($dateParts) === 3
            && ctype_digit(implode('', $dateParts))
            && checkdate((int)$dateParts[1], (int)$dateParts[2], (int)$dateParts[0])
            && $date === sprintf('%04d-%02d-%02d', (int)$dateParts[0], (int)$dateParts[1], (int)$dateParts[2]);
        $filterError = null;
        if (!$dateValid || $date < date('Y-m-d')) {
            $date = date('Y-m-d');
            $filterError = 'Ngày xem không hợp lệ hoặc đã qua. Đang hiển thị lịch từ hôm nay.';
        }

        $nextHour = (int)date('G') + (date('i') === '00' ? 0 : 1);
        $defaultTime = $nextHour <= 22 ? sprintf('%02d:00', max(6, $nextHour)) : '18:00';
        if ($nextHour > 22 && $date === date('Y-m-d') && !isset($_GET['date'])) {
            $date = date('Y-m-d', strtotime('+1 day'));
        }
        $time = $_GET['time'] ?? $defaultTime;
        if (!is_string($time) || !preg_match('/^(0[6-9]|1[0-9]|2[0-2]):00$/', $time)) {
            $time = '18:00';
            $filterError = 'Vui lòng chọn giờ bắt đầu từ 06:00 đến 22:00.';
        }
        if ($date === date('Y-m-d') && $time . ':00' <= date('H:i:s')) {
            $nextAvailableHour = (int)date('G') + 1;
            if ($nextAvailableHour <= 22) {
                $time = sprintf('%02d:00', max(6, $nextAvailableHour));
            } else {
                $date = date('Y-m-d', strtotime('+1 day'));
                $time = '18:00';
            }
            $filterError = 'Khung giờ đã qua. Đang hiển thị khung giờ sắp tới.';
        }

        $type = $_GET['type'] ?? '';
        if (!is_string($type) || !in_array($type, ['', '5', '7', '11', 'merged'], true)) {
            $type = '';
        }

        $districtOptions = [
            'Ba Đình', 'Bắc Từ Liêm', 'Cầu Giấy', 'Đống Đa', 'Gia Lâm', 'Hà Đông',
            'Hai Bà Trưng', 'Hoàn Kiếm', 'Hoàng Mai', 'Long Biên', 'Nam Từ Liêm',
            'Tây Hồ', 'Thanh Xuân', 'Đông Anh',
        ];
        $district = $_GET['district'] ?? '';
        if (!is_string($district)
            || ($district !== '__unassigned' && $district !== '' && !in_array($district, $districtOptions, true))) {
            $district = '';
        }

        $availableOnly = ($_GET['availability'] ?? '') === 'available';
        $startTime = $time . ':00';
        $endTime = date('H:i:s', strtotime($startTime . ' +1 hour'));
        $currentUser = $this->user->getActiveUser();
        $pitches = $this->pitch->getPublicListings(
            $date,
            $startTime,
            $endTime,
            $type,
            false,
            $district,
            (int)($currentUser['id'] ?? 0)
        );
        foreach ($pitches as &$pitch) {
            $pitch['code'] = 'S' . str_pad((string)$pitch['id'], 3, '0', STR_PAD_LEFT);
            $fieldCount = max(1, (int)($pitch['field_count'] ?? 1));
            $pitch['available_court_count'] = 0;
            if ($pitch['availability_status'] !== 'outside_hours') {
                $blockedCourts = [];
                foreach ($this->pitch->getBlockedCourts((int)$pitch['id'], $date, $startTime, $endTime) as $block) {
                    $courtNumber = (int)$block['court_number'];
                    if ($courtNumber < 1 || $courtNumber > $fieldCount) {
                        continue;
                    }
                    $blockedCourts[$courtNumber][$block['block_type']] = true;
                }
                $pitch['available_court_count'] = $fieldCount - count($blockedCourts);
                if ($pitch['available_court_count'] === 0) {
                    $hasBooking = false;
                    foreach ($blockedCourts as $blockTypes) {
                        if (isset($blockTypes['booked'])) {
                            $hasBooking = true;
                            break;
                        }
                    }
                    $pitch['availability_status'] = $hasBooking ? 'booked' : 'maintenance';
                }
            }
        }
        unset($pitch);
        if ($availableOnly) {
            $pitches = array_values(array_filter(
                $pitches,
                static fn ($pitch) => $pitch['availability_status'] === 'available'
            ));
        }

        $success = getFlash('success');
        $error   = getFlash('error') ?: $filterError;
        $currentUser = $this->user->getActiveUser();

        return view('home', [
            'pitches' => $pitches,
            'services' => $this->service->getActive(),
            'success' => $success,
            'error'   => $error,
            'filters' => [
                'date' => $date,
                'time' => $time,
                'type' => (string)$type,
                'availability' => $availableOnly ? 'available' : '',
                'district' => $district,
            ],
            'timeOptions' => range(6, 22),
            'districtOptions' => $districtOptions,
            'currentUser' => $currentUser,
            'notificationCount' => ($currentUser['role'] ?? '') === 'USER'
                ? $this->notification->unreadCount((int)$currentUser['id'])
                : 0,
        ]);
    }

    private function calculatePitchPeriodPrice($pitchId, $startTime, $endTime, $date, $fallbackPrice)
    {
        $rows = $this->timeSlot->forPitch((int)$pitchId);
        if (!$rows) {
            return max(0, round(((strtotime('1970-01-01 ' . $endTime) - strtotime('1970-01-01 ' . $startTime)) / 3600) * (float)$fallbackPrice, 0));
        }

        $isWeekend = in_array((int)date('N', strtotime($date)), [6, 7], true);
        $startSec = strtotime('1970-01-01 ' . $startTime);
        $endSec = strtotime('1970-01-01 ' . $endTime);
        if (substr($endTime, 0, 5) === '00:00') $endSec = 86400;
        if ($endSec <= $startSec) $endSec += 86400;
        $total = 0;
        foreach ($rows as $row) {
            $rowStart = strtotime('1970-01-01 ' . $row['start_time']);
            $rowEnd = strtotime('1970-01-01 ' . $row['end_time']);
            if (substr($row['end_time'], 0, 5) === '00:00') $rowEnd = 86400;
            if ($rowEnd <= $rowStart) $rowEnd += 86400;
            $overlapStart = max($startSec, $rowStart);
            $overlapEnd = min($endSec, $rowEnd);
            if ($overlapEnd <= $overlapStart) continue;
            $hours = ($overlapEnd - $overlapStart) / 3600;
            $total += $hours * (float)($isWeekend ? $row['weekend_price'] : $row['weekday_price']);
        }
        return (float)$total;
    }

    private function publicTimeSlots($openingTime = '06:00:00', $closingTime = '23:00:00', $pitchId = null)
    {
        $slots = [];
        $start = ((int)substr($openingTime, 0, 2) * 3600) + ((int)substr($openingTime, 3, 2) * 60);
        $close = ((int)substr($closingTime, 0, 2) * 3600) + ((int)substr($closingTime, 3, 2) * 60);
        if (substr($closingTime, 0, 5) === '00:00') $close = 86400;
        if ($close < $start) $close += 86400;

        $customRows = $pitchId ? $this->timeSlot->forPitch((int)$pitchId) : [];
        if ($customRows) {
            foreach ($customRows as $row) {
                $slotStart = ((int)substr($row['start_time'], 0, 2) * 3600)
                    + ((int)substr($row['start_time'], 3, 2) * 60);
                $slotEnd = ((int)substr($row['end_time'], 0, 2) * 3600)
                    + ((int)substr($row['end_time'], 3, 2) * 60);
                if (substr($row['end_time'], 0, 5) === '00:00') $slotEnd = 86400;
                if ($slotStart < $start) $slotStart += 86400;
                if ($slotEnd <= $slotStart) $slotEnd += 86400;
                if ($slotStart < $start || $slotEnd > $close || $slotEnd <= $slotStart) continue;
                $slots[] = [
                    'label' => substr($row['start_time'], 0, 5) . ' - ' . substr($row['end_time'], 0, 5),
                    'start' => substr($row['start_time'], 0, 5),
                    'end' => substr($row['end_time'], 0, 5),
                    'start_sec' => $slotStart,
                    'end_sec' => $slotEnd,
                ];
            }
            usort($slots, static fn ($a, $b) => $a['start_sec'] <=> $b['start_sec']);
            return $slots;
        }

        for ($slotStart = $start; $slotStart + 3600 <= $close; $slotStart += 3600) {
            $slotEnd = $slotStart + 3600;
            $slots[] = [
                'label' => gmdate('H:i', $slotStart) . ' - ' . gmdate('H:i', $slotEnd),
                'start' => gmdate('H:i', $slotStart),
                'end' => gmdate('H:i', $slotEnd),
                'start_sec' => $slotStart,
                'end_sec' => $slotEnd,
            ];
        }
        return $slots;
    }

    public function schedule()
    {
        $date = $_GET['date'] ?? date('Y-m-d');
        $dateParts = is_string($date) ? explode('-', $date) : [];
        $dateValid = count($dateParts) === 3
            && ctype_digit(implode('', $dateParts))
            && checkdate((int)$dateParts[1], (int)$dateParts[2], (int)$dateParts[0])
            && $date === sprintf('%04d-%02d-%02d', (int)$dateParts[0], (int)$dateParts[1], (int)$dateParts[2]);
        $error = null;
        if (!$dateValid || $date < date('Y-m-d')) {
            $date = date('Y-m-d');
            $error = 'Ngày xem không hợp lệ hoặc đã qua. Đang hiển thị lịch từ hôm nay.';
        }

        $nowTimestamp = time();
        $earliestStartTimestamp = intdiv($nowTimestamp + 59, 60) * 60;
        $earliestStartTime = date('H:i', $earliestStartTimestamp);
        $earliestStartSeconds = ((int)date('G', $earliestStartTimestamp) * 3600)
            + ((int)date('i', $earliestStartTimestamp) * 60);
        $pitches = [];
        foreach ($this->pitch->all('active') as $pitch) {
            if (!empty($pitch['is_merged'])) {
                continue;
            }
            $start = ((int)substr($pitch['opening_time'] ?? '06:00:00', 0, 2) * 3600)
                + ((int)substr($pitch['opening_time'] ?? '06:00:00', 3, 2) * 60);
            $baseSlots = $this->publicTimeSlots(
                $pitch['opening_time'] ?? Booking::MIN_OPERATING_HOUR,
                $pitch['closing_time'] ?? Booking::MAX_OPERATING_HOUR,
                (int)$pitch['id']
            );
            $fieldCount = max(1, (int)($pitch['field_count'] ?? 1));

            for ($courtNumber = 1; $courtNumber <= $fieldCount; $courtNumber++) {
                $slots = $baseSlots;
                $bookings = $this->booking->getByPitchAndDate((int)$pitch['id'], $date, false, $courtNumber);
                $locks = $this->pitchLock->getByPitchAndDate((int)$pitch['id'], $date, $courtNumber);
                foreach ($slots as &$slot) {
                    $slotStart = $slot['start_sec'];
                    $slotEnd = $slot['end_sec'] ?? ($slotStart + 3600);
                    $slot['status'] = 'available';
                    $slot['late_booking'] = false;

                    foreach ($locks as $lock) {
                        $lockStart = ((int)substr($lock['start_time'], 0, 2) * 3600)
                            + ((int)substr($lock['start_time'], 3, 2) * 60);
                        $lockEnd = ((int)substr($lock['end_time'], 0, 2) * 3600)
                            + ((int)substr($lock['end_time'], 3, 2) * 60);
                        if (substr($lock['end_time'], 0, 5) === '00:00') $lockEnd = 86400;
                        if ($lockStart < $start) $lockStart += 86400;
                        if ($lockEnd <= $lockStart) $lockEnd += 86400;
                        if ($slotStart < $lockEnd && $slotEnd > $lockStart) {
                            $slot['status'] = 'locked';
                            break;
                        }
                    }

                    if ($slot['status'] === 'available') {
                        foreach ($bookings as $booking) {
                            $bookingStart = ((int)substr($booking['start_time'], 0, 2) * 3600)
                                + ((int)substr($booking['start_time'], 3, 2) * 60);
                            $bookingEnd = ((int)substr($booking['end_time'], 0, 2) * 3600)
                                + ((int)substr($booking['end_time'], 3, 2) * 60);
                            if (substr($booking['end_time'], 0, 5) === '00:00') $bookingEnd = 86400;
                            if ($bookingStart < $start) $bookingStart += 86400;
                            if ($bookingEnd <= $bookingStart) $bookingEnd += 86400;
                            if ($slotStart < $bookingEnd && $slotEnd > $bookingStart) {
                                $slot['status'] = 'booked';
                                break;
                            }
                        }
                    }

                    if ($slot['status'] === 'available' && $date === date('Y-m-d')) {
                        if ($slotEnd <= $earliestStartSeconds) {
                            $slot['status'] = 'past';
                        } elseif ($slotStart < $earliestStartSeconds) {
                            $slot['late_booking'] = true;
                        }
                    }
                }
                unset($slot);

                $courtPitch = $pitch;
                $courtPitch['court_number'] = $courtNumber;
                $courtPitch['slots'] = $slots;
                $pitches[] = $courtPitch;
            }
        }

        $currentUser = $this->user->getActiveUser();
        return view('schedule', [
            'date' => $date,
            'pitches' => $pitches,
            'error' => $error,
            'currentUser' => $currentUser,
            'notificationCount' => ($currentUser['role'] ?? '') === 'USER'
                ? $this->notification->unreadCount((int)$currentUser['id'])
                : 0,
        ]);
    }

    public function checkOverlap()
    {
        header('Content-Type: application/json; charset=utf-8');

        $pitchId = (int)($_GET['pitch_id'] ?? 0);
        $courtNumber = (int)($_GET['court_number'] ?? 1);
        $date = trim((string)($_GET['booking_date'] ?? ''));
        $startTime = trim((string)($_GET['start_time'] ?? ''));
        $endTime = trim((string)($_GET['end_time'] ?? ''));

        $pitch = $this->pitch->find($pitchId);
        if (!$pitch || $pitch['status'] !== 'active') {
            echo json_encode(['ok' => false, 'message' => 'Sân không tồn tại hoặc ngừng hoạt động'], JSON_UNESCAPED_UNICODE);
            return;
        }
        if ($courtNumber < 1 || $courtNumber > max(1, (int)($pitch['field_count'] ?? 1))) {
            echo json_encode(['ok' => false, 'message' => 'Sân con không hợp lệ'], JSON_UNESCAPED_UNICODE);
            return;
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)
            || !preg_match('/^\d{2}:\d{2}:\d{2}$/', $startTime)
            || !preg_match('/^\d{2}:\d{2}:\d{2}$/', $endTime)) {
            $occurrencesJson = trim((string)($_GET['occurrences'] ?? ''));
            $occurrences = $occurrencesJson !== '' ? json_decode($occurrencesJson, true) : null;
            if (!is_array($occurrences) || !$occurrences) {
                echo json_encode(['ok' => false, 'message' => 'Thông tin ngày hoặc giờ không hợp lệ'], JSON_UNESCAPED_UNICODE);
                return;
            }
        } else {
            $occurrences = [[
                'date' => $date,
                'start_time' => $startTime,
                'end_time' => $endTime,
            ]];
        }

        foreach ($occurrences as $occurrence) {
            $occurrenceDate = trim((string)($occurrence['date'] ?? ''));
            $occurrenceStart = trim((string)($occurrence['start_time'] ?? ''));
            $occurrenceEnd = trim((string)($occurrence['end_time'] ?? ''));
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $occurrenceDate)
                || !preg_match('/^\d{2}:\d{2}:\d{2}$/', $occurrenceStart)
                || !preg_match('/^\d{2}:\d{2}:\d{2}$/', $occurrenceEnd)) {
                echo json_encode(['ok' => false, 'message' => 'Thông tin buổi đặt cố định không hợp lệ'], JSON_UNESCAPED_UNICODE);
                return;
            }

            $lock = $this->pitchLock->checkOverlap(
                $pitchId,
                $occurrenceDate,
                $occurrenceStart,
                $occurrenceEnd,
                null,
                $courtNumber
            );
            if ($lock) {
                echo json_encode([
                    'ok' => false,
                    'locked' => true,
                    'message' => !empty($overlap['merge_unavailable'])
                        ? 'Sân ghép chỉ đặt được trong ngày và khung giờ đã đăng ký.'
                        : 'Bạn có thể chọn khung giờ khác hoặc chuyển sang đặt sân theo ngày.',
                    'lock' => $lock,
                    'conflict_date' => $occurrenceDate,
                ], JSON_UNESCAPED_UNICODE);
                return;
            }

            $overlap = $this->booking->checkOverlap(
                $pitchId,
                $occurrenceDate,
                $occurrenceStart,
                $occurrenceEnd,
                null,
                $courtNumber
            );
            if ($overlap) {
                echo json_encode([
                    'ok' => false,
                    'overlap' => true,
                    'message' => 'Bạn có thể chọn khung giờ khác hoặc chuyển sang đặt sân theo ngày.',
                    'booking' => $overlap,
                    'conflict_date' => $occurrenceDate,
                ], JSON_UNESCAPED_UNICODE);
                return;
            }
        }

        echo json_encode([
            'ok' => true,
            'overlap' => false,
            'message' => 'Khung giờ này trống',
        ], JSON_UNESCAPED_UNICODE);
    }

    public function show($id)
    {
        $pitch = $this->pitch->find($id);
        if (!$pitch || $pitch['status'] !== 'active') {
            redirect404();
            return;
        }

        $fieldCount = max(1, (int)($pitch['field_count'] ?? 1));
        $courtNumber = filter_var($_GET['court'] ?? ($_SESSION['old']['court_number'] ?? 1), FILTER_VALIDATE_INT);
        if ($courtNumber === false || $courtNumber < 1 || $courtNumber > $fieldCount) {
            $courtNumber = 1;
        }

        $date  = $_GET['date'] ?? date('Y-m-d');
        $today = date('Y-m-d');
        if ($date < $today) $date = $today;

        $openingTime = $pitch['opening_time'] ?? '06:00:00';
        $closingTime = $pitch['closing_time'] ?? '23:00:00';
        $merge = null;
        if (!empty($pitch['is_merged'])) {
            $currentUser = $this->user->getActiveUser();
            $merge = isset($_GET['date'])
                ? $this->pitchMerge->findActiveByPitchAndDate((int)$id, $date)
                : $this->pitchMerge->findActiveByPitch((int)$id);
            if (!$merge) {
                redirect404();
                return;
            }
            if (!empty($merge['reserved_for_user_id'])
                && (int)$merge['reserved_for_user_id'] !== (int)($currentUser['id'] ?? 0)) {
                redirect404();
                return;
            }
            $date = $merge['merge_date'];
            $openingTime = $merge['start_time'];
            $closingTime = $merge['end_time'];
        }
        $hourSlots = $this->publicTimeSlots($openingTime, $closingTime, (int)$id);
        $bookings  = $this->booking->getByPitchAndDate($id, $date, false, $courtNumber);
        $locks = $this->pitchLock->getByPitchAndDate($id, $date, $courtNumber);
        $nowTimestamp = time();
        $earliestStartTimestamp = intdiv($nowTimestamp + 59, 60) * 60;
        $earliestStartTime = date('H:i', $earliestStartTimestamp);
        $earliestStartSeconds = ((int)date('G', $earliestStartTimestamp) * 3600)
            + ((int)date('i', $earliestStartTimestamp) * 60);
        $pastSlots = [];
        if ($date === date('Y-m-d')) {
            foreach ($hourSlots as $idx => $slot) {
                $slotEnd = $slot['end_sec'] ?? ($slot['start_sec'] + 3600);
                if ($slotEnd <= $earliestStartSeconds) {
                    $pastSlots[$idx] = true;
                }
            }
        }

        $takenSlots = [];
        $lockedSlots = [];
        $openingSec = ((int)substr($openingTime, 0, 2) * 3600)
            + ((int)substr($openingTime, 3, 2) * 60);
        foreach ($bookings as $bk) {
            $sH = (int)substr($bk['start_time'], 0, 2);
            $sM = (int)substr($bk['start_time'], 3, 2);
            $eH = (int)substr($bk['end_time'], 0, 2);
            $eM = (int)substr($bk['end_time'], 3, 2);
            $sStart = $sH * 3600 + $sM * 60;
            $sEnd   = $eH * 3600 + $eM * 60;
            if (substr($bk['end_time'], 0, 5) === '00:00') $sEnd = 86400;
            if ($sStart < $openingSec) $sStart += 86400;
            if ($sEnd <= $sStart) $sEnd += 86400;
            foreach ($hourSlots as $idx => $hs) {
                $slotStart = $hs['start_sec'];
                $slotEnd   = $hs['end_sec'] ?? ($slotStart + 3600);
                if ($slotStart < $sEnd && $slotEnd > $sStart) {
                    $takenSlots[$idx] = $bk;
                }
            }
        }
        foreach ($locks as $lock) {
            $sStart = ((int)substr($lock['start_time'], 0, 2) * 3600)
                + ((int)substr($lock['start_time'], 3, 2) * 60);
            $sEnd = ((int)substr($lock['end_time'], 0, 2) * 3600)
                + ((int)substr($lock['end_time'], 3, 2) * 60);
            if (substr($lock['end_time'], 0, 5) === '00:00') $sEnd = 86400;
            if ($sStart < $openingSec) $sStart += 86400;
            if ($sEnd <= $sStart) $sEnd += 86400;
            foreach ($hourSlots as $idx => $hs) {
                $slotEnd = $hs['end_sec'] ?? ($hs['start_sec'] + 3600);
                if ($hs['start_sec'] < $sEnd && $slotEnd > $sStart) {
                    $lockedSlots[$idx] = $lock;
                }
            }
        }

        $success = getFlash('success');
        $error   = getFlash('error');
        $timePrices = $this->timeSlot->forPitch((int)$id);
        if (!$timePrices) {
            $timePrices = [];
            $firstHour = !empty($pitch['is_merged']) ? (int)substr($openingTime, 0, 2) : 6;
            $lastHour = !empty($pitch['is_merged']) ? (int)substr($closingTime, 0, 2) : 23;
            for ($hour = $firstHour; $hour < $lastHour; $hour++) {
                $start = sprintf('%02d:00', $hour);
                $end = sprintf('%02d:00', $hour + 1);
                $timePrices[] = [
                    'start_time' => $start . ':00',
                    'end_time' => $end . ':00',
                    'weekday_price' => (float)$pitch['price_per_hour'],
                    'weekend_price' => (float)$pitch['price_per_hour'],
                ];
            }
        }

        $currentUser = $this->user->getActiveUser();
        $old = is_array($_SESSION['old'] ?? null) ? $_SESSION['old'] : [];
        foreach ([
            'booking_mode',
            'booking_start_date',
            'booking_weekdays',
            'booking_weekday_slots',
        ] as $field) {
            if (isset($_GET[$field])) {
                $old[$field] = $_GET[$field];
            }
        }
        return view('pitches.show', [
            'pitch'         => $pitch,
            'merge'         => $merge,
            'ratings'       => $this->pitchRating->forPitch((int)$id),
            'ratingSummary' => $this->pitchRating->summaryForPitch((int)$id),
            'services'      => $this->service->getActive(),
            'hourSlots'     => $hourSlots,
            'date'          => $date,
            'courtNumber'   => $courtNumber,
            'fieldCount'    => $fieldCount,
            'takenSlots'    => $takenSlots,
            'lockedSlots'   => $lockedSlots,
            'pastSlots'     => $pastSlots,
            'bookingsToday' => $bookings,
            'minStart'      => $date === date('Y-m-d') && $earliestStartTime > formatTime($openingTime)
                ? $earliestStartTime
                : formatTime($openingTime),
            'openingTime'   => formatTime($openingTime),
            'maxStart'      => date('H:i', strtotime($closingTime . ' -1 minute')),
            'minEnd'        => date('H:i', strtotime($openingTime . ' +1 minute')),
            'maxEnd'        => formatTime($closingTime),
            'bookingStartDate' => $date >= date('Y-m-d') ? $date : date('Y-m-d'),
            'success'       => $success,
            'error'         => $error,
            'old'           => $old,
            'timePrices'    => $timePrices,
            'currentUser'   => $currentUser,
            'notificationCount' => ($currentUser['role'] ?? '') === 'USER'
                ? $this->notification->unreadCount((int)$currentUser['id'])
                : 0,
        ]);
    }

    /**
     * Trang xem dịch vụ dành cho người dùng.
     * Dữ liệu lấy trực tiếp từ bảng `services` (cùng nguồn với trang quản trị admin)
     * nên mọi thay đổi về tên, giá, đơn vị, tồn kho, ảnh, trạng thái đều được đồng bộ.
     */
    public function services()
    {
        $activeServices = $this->service->getActive();

        // Nhóm dịch vụ theo danh mục, giữ đúng thứ tự và nhãn của Service::CATEGORIES
        $grouped = [];
        foreach (Service::CATEGORIES as $key => $label) {
            $grouped[$key] = [
                'name'     => $label,
                'color'    => Service::getCategoryColor($key),
                'services' => [],
            ];
        }
        foreach ($activeServices as $service) {
            $category = $service['category'] ?? 'other';
            if (!isset($grouped[$category])) {
                $category = 'other';
            }
            $grouped[$category]['services'][] = $service;
        }
        // Chỉ giữ lại những danh mục thực sự có dịch vụ
        $grouped = array_filter($grouped, static fn ($group) => !empty($group['services']));

        $currentUser = $this->user->getActiveUser();

        return view('services.index', [
            'groupedServices' => $grouped,
            'totalServices'   => count($activeServices),
            'success'         => getFlash('success'),
            'error'           => getFlash('error'),
            'currentUser'     => $currentUser,
            'notificationCount' => ($currentUser['role'] ?? '') === 'USER'
                ? $this->notification->unreadCount((int)$currentUser['id'])
                : 0,
        ]);
    }

    public function bookingStore($detailsToken = null)
    {
        $currentUser = $this->user->getActiveUser();
        if (!$currentUser || ($currentUser['role'] ?? '') !== 'USER') {
            setFlash('error', 'Vui lòng đăng nhập tài khoản khách hàng trước khi đặt sân.');
            redirect('login');
            return;
        }
        if (!$this->user->isEmailVerified((int)$currentUser['id'])) {
            setFlash('error', 'Bạn cần xác thực email trong trang Thông tin tài khoản trước khi đặt sân.');
            redirect('my-account');
            return;
        }
        if (!isValidCsrfToken($_POST['_csrf_token'] ?? null)) {
            setFlash('error', 'Phiên yêu cầu không hợp lệ hoặc đã hết hạn. Vui lòng thử lại.');
            redirect($detailsToken ? 'bookings/details/' . $detailsToken : '/');
            return;
        }

        if ($detailsToken !== null) {
            $detailsCheckout = $_SESSION['booking_details_checkouts'][$detailsToken] ?? null;
            if (!is_array($detailsCheckout)
                || (int)($detailsCheckout['user_id'] ?? 0) !== (int)$currentUser['id']
                || (int)($detailsCheckout['created_at'] ?? 0) < time() - self::CHECKOUT_TTL_SECONDS) {
                unset($_SESSION['booking_details_checkouts'][$detailsToken]);
                setFlash('error', 'Phiên đặt sân không hợp lệ hoặc đã hết hạn. Vui lòng chọn khung giờ lại.');
                redirect('pitches/' . (int)($_POST['pitch_id'] ?? 0));
                return;
            }

            $customerData = [
                'customer_name' => is_string($_POST['customer_name'] ?? null) ? trim($_POST['customer_name']) : '',
                'customer_phone' => is_string($_POST['customer_phone'] ?? null) ? trim($_POST['customer_phone']) : '',
                'customer_email' => is_string($_POST['customer_email'] ?? null) ? trim($_POST['customer_email']) : '',
                'notes' => is_string($_POST['notes'] ?? null) ? trim($_POST['notes']) : '',
            ];
            $formOld = $customerData;
            $formOld['cancellation_policy_accepted'] = ($_POST['cancellation_policy_accepted'] ?? '') === '1';
            if (!$formOld['cancellation_policy_accepted']) {
                $formOld['cancellation_policy_error'] = true;
                keepOld($formOld);
                setFlash('error', 'Vui lòng đọc và xác nhận chính sách hủy sân trước khi tiếp tục.');
                redirect('bookings/details/' . $detailsToken);
                return;
            }
            $contactErrors = $this->validate($this->validator, $customerData, [
                'customer_name' => 'required|min:2|max:100',
                'customer_phone' => 'required|regex:/^0[0-9]{9,10}$/',
                'customer_email' => 'required|email',
                'notes' => 'nullable|max:500',
            ]);
            if (
                empty($contactErrors)
                && strcasecmp($customerData['customer_email'], trim((string)$currentUser['email'])) !== 0
            ) {
                $contactErrors['customer_email'] = 'Email đặt sân phải trùng với email đã xác thực trong tài khoản.';
            }
            if (!empty($contactErrors)) {
                keepOld($formOld);
                setFlash('error', reset($contactErrors));
                redirect('bookings/details/' . $detailsToken);
                return;
            }

            $_POST = array_merge(
                $detailsCheckout['data'],
                $customerData,
                ['_csrf_token' => $_POST['_csrf_token']]
            );
        }

        $data = $_POST;
        keepOld($data);
        $bookingMode = $data['booking_mode'] ?? 'single';
        $data['booking_mode'] = $bookingMode;
        $isMonthly = in_array($bookingMode, ['monthly', 'monthly_weekdays'], true);
        $isWeekdayMonthly = $bookingMode === 'monthly_weekdays';
        $data['court_number'] = $data['court_number'] ?? '1';
        $rules = [
            'booking_mode'   => 'required|in:single,monthly,monthly_weekdays',
            'pitch_id'       => 'required|integer',
            'court_number'   => 'required|integer|min:1',
            'notes'          => 'nullable|max:500',
        ];
        if (!$isWeekdayMonthly) {
            $rules['start_time'] = 'required|regex:/^\d{2}:\d{2}$/';
            $rules['end_time'] = 'required|regex:/^\d{2}:\d{2}$/';
        }
        if ($detailsToken !== null) {
            $rules['customer_name'] = 'required|min:2|max:100';
            $rules['customer_phone'] = 'required|regex:/^0[0-9]{9,10}$/';
            $rules['customer_email'] = 'required|email';
        }
        if ($isMonthly) {
            $rules['booking_start_date'] = 'required|regex:/^\d{4}-\d{2}-\d{2}$/';
        } else {
            $rules['booking_date'] = 'required|date';
        }

        $errors = $this->validate($this->validator, $data, $rules);
        $selectedWeekdays = [];
        if ($isWeekdayMonthly) {
            $weekdayInput = $data['booking_weekdays'] ?? null;
            if (!is_array($weekdayInput) || !$weekdayInput) {
                $errors['booking_weekdays'] = 'Chọn ít nhất một ngày trong tuần.';
            } else {
                foreach ($weekdayInput as $weekday) {
                    if (!is_scalar($weekday) || !preg_match('/^[1-7]$/', (string)$weekday)) {
                        $errors['booking_weekdays'] = 'Ngày trong tuần được chọn không hợp lệ.';
                        break;
                    }
                    $weekday = (int)$weekday;
                    if (in_array($weekday, $selectedWeekdays, true)) {
                        $errors['booking_weekdays'] = 'Ngày trong tuần không được chọn lặp lại.';
                        break;
                    }
                    $selectedWeekdays[] = $weekday;
                }
                sort($selectedWeekdays);
            }
            $data['booking_weekdays'] = array_map('strval', $selectedWeekdays);
        }

        $bookingDate = $data['booking_date'] ?? '';
        $startTime   = trim($data['start_time'] ?? '') . ':00';
        $endTime     = trim($data['end_time']   ?? '') . ':00';
        if (strlen($startTime) === 5) $startTime .= ':00';
        if (strlen($endTime)   === 5) $endTime   .= ':00';

        $pitch = $this->pitch->find((int)($data['pitch_id'] ?? 0));
        if (!$pitch || $pitch['status'] !== 'active') {
            $errors['pitch_id'] = 'Sân không tồn tại hoặc hiện không nhận đặt sân';
        } elseif ((int)$data['court_number'] > max(1, (int)($pitch['field_count'] ?? 1))) {
            $errors['court_number'] = 'Sân con được chọn không tồn tại tại địa điểm này.';
        }
        if ($pitch && !empty($pitch['is_merged']) && $isMonthly) {
            $errors['booking_mode'] = 'Sân ghép chỉ nhận đặt một lần trong ngày đã ghép.';
        }
        if ($pitch && !empty($pitch['is_merged']) && !$isMonthly
            && is_string($bookingDate) && $bookingDate !== '') {
            $merge = $this->pitchMerge->findActiveByPitchAndDate((int)$pitch['id'], (string)$bookingDate);
            if (!$merge) {
                $errors['pitch_id'] = 'Lịch ghép sân không còn hiệu lực.';
            } elseif (!empty($merge['reserved_for_user_id'])) {
                if ((int)$merge['reserved_for_user_id'] !== (int)$currentUser['id']) {
                    $errors['pitch_id'] = 'Sân ghép này đã được dành riêng cho khách hàng khác.';
                } elseif (
                    $merge['merge_date'] < date('Y-m-d')
                    || ($merge['merge_date'] === date('Y-m-d') && $merge['start_time'] <= date('H:i:s'))
                ) {
                    $errors['booking_date'] = 'Khung giờ yêu cầu đã bắt đầu hoặc đã qua.';
                } elseif (
                    (string)$bookingDate !== (string)$merge['merge_date']
                    || substr($startTime, 0, 5) !== substr($merge['start_time'], 0, 5)
                    || substr($endTime, 0, 5) !== substr($merge['end_time'], 0, 5)
                ) {
                    $errors['start_time'] = 'Yêu cầu ghép sân này chỉ nhận đặt đúng ngày và khung giờ đã đăng ký.';
                }
            }
        }
        $courtNumber = max(1, (int)$data['court_number']);

        $weekdayTimeRanges = [];
        $weekdayTimeLabels = [];
        if ($isWeekdayMonthly && $pitch) {
            $slotOptions = $this->publicTimeSlots(
                $pitch['opening_time'] ?? Booking::MIN_OPERATING_HOUR,
                $pitch['closing_time'] ?? Booking::MAX_OPERATING_HOUR,
                (int)$pitch['id']
            );
            $slotSelections = $data['booking_weekday_slots'] ?? null;
            if (!is_array($slotSelections)) {
                $errors['booking_weekday_slots'] = 'Chọn khung giờ cho từng thứ đã chọn.';
            } else {
                foreach ($slotSelections as $weekday => $selectedSlots) {
                    if (!is_scalar($weekday)
                        || !preg_match('/^[1-7]$/', (string)$weekday)
                        || !in_array((int)$weekday, $selectedWeekdays, true)) {
                        $errors['booking_weekday_slots'] = 'Khung giờ được gửi cho thứ không được chọn.';
                        break;
                    }
                }

                foreach ($selectedWeekdays as $weekday) {
                    $selectedSlots = $slotSelections[$weekday] ?? null;
                    if (!is_array($selectedSlots) || !$selectedSlots) {
                        $errors['booking_weekday_slots'] = 'Chọn ít nhất một khung giờ cho mỗi thứ đã chọn.';
                        break;
                    }
                    $selectedIndices = [];
                    foreach ($selectedSlots as $slotIndex) {
                        if (!is_scalar($slotIndex)
                            || !ctype_digit((string)$slotIndex)
                            || !array_key_exists((int)$slotIndex, $slotOptions)) {
                            $errors['booking_weekday_slots'] = 'Có khung giờ không hợp lệ.';
                            break 2;
                        }
                        $slotIndex = (int)$slotIndex;
                        if (in_array($slotIndex, $selectedIndices, true)) {
                            $errors['booking_weekday_slots'] = 'Khung giờ không được chọn lặp lại.';
                            break 2;
                        }
                        $selectedIndices[] = $slotIndex;
                    }
                    sort($selectedIndices);
                    $selectedSlots = array_map(
                        static fn ($index) => $slotOptions[$index],
                        $selectedIndices
                    );
                    for ($index = 1, $count = count($selectedSlots); $index < $count; $index++) {
                        if ($selectedSlots[$index - 1]['end_sec'] !== $selectedSlots[$index]['start_sec']) {
                            $errors['booking_weekday_slots'] = 'Các khung giờ trong cùng một thứ phải liền nhau.';
                            break 2;
                        }
                    }
                    $weekdayTimeRanges[$weekday] = [
                        'start' => $selectedSlots[0]['start'],
                        'end' => $selectedSlots[count($selectedSlots) - 1]['end'],
                    ];
                    $weekdayTimeLabels[$weekday] = self::WEEKDAY_LABELS[$weekday] . ': '
                        . $weekdayTimeRanges[$weekday]['start'] . '–' . $weekdayTimeRanges[$weekday]['end'];
                }
            }
        }

        $occurrenceDates = [];
        $bookingStartDate = '';
        $bookingPeriodEndDate = '';

        if (empty($errors) && $isMonthly) {
            $bookingStartDate = $data['booking_start_date'] ?? '';
            $startDateObj = \DateTime::createFromFormat('!Y-m-d', $bookingStartDate);
            $startDateValid = $startDateObj && $startDateObj->format('Y-m-d') === $bookingStartDate;
            if (!$startDateValid) {
                $errors['booking_start_date'] = 'Ngày bắt đầu không hợp lệ';
            } elseif ($bookingStartDate < date('Y-m-d')) {
                $errors['booking_start_date'] = 'Ngày bắt đầu không được trong quá khứ';
            } else {
                if ($isWeekdayMonthly) {
                    $periodEnd = (clone $startDateObj)->modify('first day of next month');
                    $bookingPeriodEndDate = (clone $periodEnd)->modify('-1 day')->format('Y-m-d');
                    for ($occurrenceDate = clone $startDateObj; $occurrenceDate < $periodEnd; $occurrenceDate->modify('+1 day')) {
                        if (in_array((int)$occurrenceDate->format('N'), $selectedWeekdays, true)) {
                            $occurrenceDateString = $occurrenceDate->format('Y-m-d');
                            $weekdayRange = $weekdayTimeRanges[(int)$occurrenceDate->format('N')] ?? null;
                            if ($weekdayRange
                                && $occurrenceDateString === date('Y-m-d')
                                && strtotime($occurrenceDateString . ' ' . $weekdayRange['start']) < time()) {
                                continue;
                            }
                            $occurrenceDates[] = $occurrenceDateString;
                        }
                    }
                } else {
                    // Gói đặt cố định giữ lịch đủ 30 ngày liên tiếp kể từ ngày bắt đầu.
                    $bookingPeriodEndDate = date(
                        'Y-m-d',
                        strtotime($bookingStartDate . ' +' . (self::MONTHLY_BOOKING_DAYS - 1) . ' days')
                    );
                    for ($i = 0; $i < self::MONTHLY_BOOKING_DAYS; $i++) {
                        $occurrenceDates[] = date('Y-m-d', strtotime($bookingStartDate . " +{$i} days"));
                    }
                }
                if (!$occurrenceDates) {
                    $errors['booking_weekdays'] = 'Không còn ngày nào khớp với thứ đã chọn trong tháng này.';
                    $bookingDate = $bookingStartDate;
                } else {
                    $bookingDate = $occurrenceDates[0];
                    if ($isWeekdayMonthly) {
                        $firstWeekday = (int)date('N', strtotime($bookingDate));
                        $startTime = $weekdayTimeRanges[$firstWeekday]['start'] . ':00';
                        $endTime = $weekdayTimeRanges[$firstWeekday]['end'] . ':00';
                        $data['start_time'] = substr($startTime, 0, 5);
                        $data['end_time'] = substr($endTime, 0, 5);
                    } elseif ($bookingDate === date('Y-m-d') && strtotime($bookingDate . ' ' . $startTime) < time()) {
                        $errors['booking_start_date'] = 'Giờ bắt đầu hôm nay đã qua, vui lòng chọn ngày khác';
                    }
                }
            }
        } elseif (empty($errors) && $bookingDate) {
            $today = date('Y-m-d');
            if ($bookingDate < $today) {
                $errors['booking_date'] = 'Ngày đặt không được trong quá khứ';
            }
        }

        if (empty($errors) && !$isWeekdayMonthly) {
            $pitchOpening = $pitch['opening_time'] ?? Booking::MIN_OPERATING_HOUR;
            $pitchClosing = $pitch['closing_time'] ?? Booking::MAX_OPERATING_HOUR;
            $openingSec = strtotime('1970-01-01 ' . $pitchOpening);
            $closingSec = substr($pitchClosing, 0, 5) === '00:00'
                ? 86400
                : strtotime('1970-01-01 ' . $pitchClosing);
            if ($closingSec < $openingSec) $closingSec += 86400;

            $startSec = strtotime('1970-01-01 ' . $startTime);
            $endSec = $endTime === '00:00:00'
                ? 86400
                : strtotime('1970-01-01 ' . $endTime);
            if ($startSec < $openingSec) $startSec += 86400;
            if ($endSec <= $startSec) $endSec += 86400;
            if ($endSec <= $startSec) {
                $errors['end_time'] = 'Giờ kết thúc phải lớn hơn giờ bắt đầu';
            } elseif ($startSec < $openingSec || $endSec > $closingSec) {
                $errors['start_time'] = 'Giờ đặt nằm ngoài khung hoạt động của sân ('
                    . substr($pitchOpening, 0, 5) . ' - ' . substr($pitchClosing, 0, 5) . ')';
            }
        }

        if (empty($errors) && $bookingMode === 'single' && $bookingDate === date('Y-m-d')) {
            $nowTimestamp = time();
            $todayStart = strtotime($bookingDate . ' ' . $startTime);
            if ($todayStart < $nowTimestamp) {
                $currentHourStart = strtotime(date('Y-m-d H:00:00', $nowTimestamp));
                $todayEnd = strtotime($bookingDate . ' ' . $endTime);
                $earliestStartTimestamp = intdiv($nowTimestamp + 59, 60) * 60;
                if ($todayStart < $currentHourStart || $todayEnd <= $nowTimestamp) {
                    $errors['start_time'] = 'Chỉ có thể đặt phần thời gian còn lại của khung giờ đang diễn ra';
                } elseif ($earliestStartTimestamp >= $todayEnd) {
                    $errors['start_time'] = 'Khung giờ còn lại quá ngắn để đặt';
                } else {
                    $startTime = date('H:i:s', $earliestStartTimestamp);
                    $data['start_time'] = date('H:i', $earliestStartTimestamp);
                }
            }
        }

        if (empty($errors) && $isMonthly) {
            foreach ($occurrenceDates as $occurrenceDate) {
                $weekday = (int)date('N', strtotime($occurrenceDate));
                $occurrenceStart = $isWeekdayMonthly
                    ? ($weekdayTimeRanges[$weekday]['start'] ?? '') . ':00'
                    : $startTime;
                $occurrenceEnd = $isWeekdayMonthly
                    ? ($weekdayTimeRanges[$weekday]['end'] ?? '') . ':00'
                    : $endTime;

                $overlap = $this->booking->checkOverlap(
                    (int)$pitch['id'],
                    $occurrenceDate,
                    $occurrenceStart,
                    $occurrenceEnd,
                    null,
                    $courtNumber
                );
                if ($overlap) {
                    $errors['_fixed_overlap'] = 'Bạn có thể chọn khung giờ khác hoặc chuyển sang đặt sân theo ngày. '
                        . 'Ngày trùng: ' . date('d/m/Y', strtotime($occurrenceDate))
                        . ' (' . substr($occurrenceStart, 0, 5) . '-' . substr($occurrenceEnd, 0, 5) . ').';
                    break;
                }

                $lockOverlap = $this->pitchLock->checkOverlap(
                    (int)$pitch['id'],
                    $occurrenceDate,
                    $occurrenceStart,
                    $occurrenceEnd,
                    null,
                    $courtNumber
                );
                if ($lockOverlap) {
                    $errors['_fixed_overlap'] = 'Bạn có thể chọn khung giờ khác hoặc chuyển sang đặt sân theo ngày. '
                        . 'Ngày bị khóa: ' . date('d/m/Y', strtotime($occurrenceDate))
                        . ' (' . substr($occurrenceStart, 0, 5) . '-' . substr($occurrenceEnd, 0, 5) . ').';
                    break;
                }
            }
        }

        $serviceItems = [];
        $selectedServiceIds = $data['selected_services'] ?? [];
        $serviceQuantities = $data['service_quantities'] ?? [];
        if (!is_array($selectedServiceIds)) {
            $selectedServiceIds = [];
        }
        if (!is_array($serviceQuantities)) {
            $serviceQuantities = [];
        }
        $availableServices = [];
        foreach ($this->service->getAvailableForBooking() as $availableService) {
            $availableServices[(int)$availableService['id']] = $availableService;
        }

        $seenServiceIds = [];
        foreach ($selectedServiceIds as $selectedServiceId) {
                if (!is_scalar($selectedServiceId) || !ctype_digit((string)$selectedServiceId)) {
                    $errors['services'] = 'Dịch vụ được chọn không hợp lệ.';
                    break;
                }
                $serviceId = (int)$selectedServiceId;
                if (isset($seenServiceIds[$serviceId])) {
                    $errors['services'] = 'Dịch vụ bị chọn lặp lại.';
                    break;
                }
                $seenServiceIds[$serviceId] = true;

                if (!isset($availableServices[$serviceId])) {
                    $errors['services'] = 'Một dịch vụ vừa hết hàng hoặc ngừng kinh doanh. Vui lòng tải lại trang.';
                    break;
                }

                $quantityInput = $serviceQuantities[$serviceId] ?? null;
                if (!is_scalar($quantityInput) || !preg_match('/^[1-9]\d*$/', (string)$quantityInput)) {
                    $errors['services'] = 'Số lượng dịch vụ được chọn không hợp lệ.';
                    break;
                }

                $quantity = (int)$quantityInput;
                $occurrenceCount = $isMonthly ? count($occurrenceDates) : 1;
                if ($quantity * $occurrenceCount > (int)$availableServices[$serviceId]['stock']) {
                    $errors['services'] = 'Dịch vụ "' . $availableServices[$serviceId]['name']
                        . '" không đủ số lượng cho ' . $occurrenceCount . ' buổi.';
                    break;
                }

                $serviceItems[] = [
                    'service_id' => $serviceId,
                    'quantity' => $quantity,
                    'unit_price' => (float)$availableServices[$serviceId]['price'],
                ];
            }

        if (!empty($errors)) {
            setFlash('error', reset($errors));
            redirect('pitches/' . ((int)($data['pitch_id'] ?? 0)) . '?date='
                . urlencode($bookingDate ?: date('Y-m-d')) . '&court=' . $courtNumber);
            return;
        }

        $hours = Booking::calcHoursDiff($startTime, $endTime);
        $occurrenceRanges = [];
        if ($isMonthly) {
            foreach ($occurrenceDates as $occurrenceDate) {
                $weekday = (int)date('N', strtotime($occurrenceDate));
                $occurrenceRanges[] = $isWeekdayMonthly
                    ? $weekdayTimeRanges[$weekday]
                    : ['start' => substr($startTime, 0, 5), 'end' => substr($endTime, 0, 5)];
            }
        }
        $serviceTotalPerSession = array_sum(array_map(
            static fn ($item) => $item['quantity'] * $item['unit_price'],
            $serviceItems
        ));
        $firstOccurrenceRange = $isMonthly && $occurrenceRanges
            ? $occurrenceRanges[0]
            : ['start' => substr($startTime, 0, 5), 'end' => substr($endTime, 0, 5)];
        $sessionTotal = max(0, round($this->calculatePitchPeriodPrice(
            (int)$pitch['id'],
            $firstOccurrenceRange['start'] . ':00',
            $firstOccurrenceRange['end'] . ':00',
            $bookingDate ?: date('Y-m-d'),
            (float)$pitch['price_per_hour']
        ), 0)) + $serviceTotalPerSession;
        $occurrenceTotals = [];
        if ($isMonthly) {
            foreach ($occurrenceDates as $index => $occurrenceDate) {
                $range = $occurrenceRanges[$index];
                $occurrencePitchPrice = $this->calculatePitchPeriodPrice(
                    (int)$pitch['id'],
                    $range['start'] . ':00',
                    $range['end'] . ':00',
                    $occurrenceDate,
                    (float)$pitch['price_per_hour']
                );
                $occurrenceTotals[] = max(0, round($occurrencePitchPrice, 0)) + $serviceTotalPerSession;
            }
            $total = array_sum($occurrenceTotals);
        } else {
            $total = $sessionTotal;
        }
        $sessionDeposit = max(1, (int)ceil($sessionTotal * 0.30));
        $deposit = $isMonthly
            ? max(1, (int)ceil($total * 0.30))
            : $sessionDeposit;
        if ($deposit < 5000) {
            setFlash('error', 'Tiền đặt cọc qua VNPay phải từ 5.000 ₫ trở lên.');
            redirect('pitches/' . (int)$pitch['id'] . '?date=' . urlencode($bookingDate));
            return;
        }

        if ($detailsToken === null) {
            $data['total_price'] = $total;
            $data['deposit'] = $deposit;
            $data['booking_count'] = $isMonthly ? count($occurrenceDates) : 1;
            $data['booking_start_date'] = $isMonthly ? $bookingStartDate : null;
            $data['booking_end_date'] = $isMonthly ? $bookingPeriodEndDate : null;
            $data['booking_weekdays'] = $isWeekdayMonthly ? $data['booking_weekdays'] : [];
            $data['booking_weekday_labels'] = array_map(
                static fn ($weekday) => self::WEEKDAY_LABELS[(int)$weekday],
                $selectedWeekdays
            );
            $data['booking_weekday_time_labels'] = $weekdayTimeLabels;
            foreach ($_SESSION['booking_details_checkouts'] ?? [] as $existingToken => $existingCheckout) {
                if (!is_array($existingCheckout)
                    || (int)($existingCheckout['created_at'] ?? 0) < time() - self::CHECKOUT_TTL_SECONDS) {
                    unset($_SESSION['booking_details_checkouts'][$existingToken]);
                }
            }
            $detailsToken = bin2hex(random_bytes(16));
            $_SESSION['booking_details_checkouts'][$detailsToken] = [
                'user_id' => (int)$currentUser['id'],
                'data' => $data,
                'created_at' => time(),
            ];

            return view('bookings.details', [
                'token' => $detailsToken,
                'expiresAt' => time() + self::CHECKOUT_TTL_SECONDS,
                'pitch' => $pitch,
                'bookingMode' => $bookingMode,
                'bookingDate' => $bookingDate,
                'bookingStartDate' => $isMonthly ? $bookingStartDate : null,
                'bookingEndDate' => $isMonthly ? $bookingPeriodEndDate : null,
                'bookingCount' => $isMonthly ? count($occurrenceDates) : 1,
                'bookingWeekdayLabels' => $data['booking_weekday_labels'],
                'bookingWeekdayTimeLabels' => $weekdayTimeLabels,
                'courtNumber' => $courtNumber,
                'startTime' => substr($startTime, 0, 5),
                'endTime' => substr($endTime, 0, 5),
                'total' => $total,
                'deposit' => $deposit,
                'currentUser' => $currentUser,
                'success' => getFlash('success'),
                'error' => getFlash('error'),
                'notificationCount' => $this->notification->unreadCount((int)$currentUser['id']),
                'old' => $_SESSION['old'] ?? [],
            ]);
        }

        $customer = $this->customer->findOrCreate(
            trim((string)$data['customer_name']),
            trim((string)$data['customer_phone']),
            isset($data['customer_email']) ? trim((string)$data['customer_email']) : null
        );

        $existingBooking = null;
        if (!$isMonthly && $detailsToken !== null) {
            $existingBooking = $this->booking->findPendingVnpayBooking(
                (int)$currentUser['id'],
                (int)$pitch['id'],
                $courtNumber,
                $bookingDate,
                $startTime,
                $endTime
            );
        }

        if ($existingBooking) {
            $result = [
                'success' => true,
                'id' => (int)$existingBooking['id'],
                'reuse' => true,
            ];
        } elseif ($isMonthly) {
            $occurrences = [];
            $depositPerOccurrence = intdiv($deposit, count($occurrenceDates));
            $remainingDeposit = $deposit % count($occurrenceDates);
            foreach ($occurrenceDates as $index => $date) {
                $occurrences[] = [
                    'booking_date' => $date,
                    'start_time' => $occurrenceRanges[$index]['start'] . ':00',
                    'end_time' => $occurrenceRanges[$index]['end'] . ':00',
                    'total_price' => $occurrenceTotals[$index],
                    'deposit' => $depositPerOccurrence + ($index < $remainingDeposit ? 1 : 0),
                ];
            }
            $result = $this->booking->createMonthlySeries([
                'customer_id' => (int)$customer['id'],
                'pitch_id' => (int)$pitch['id'],
                'court_number' => $courtNumber,
                'booking_month' => $bookingStartDate,
                'recurrence_type' => $isWeekdayMonthly ? 'weekdays' : 'daily_30',
                'recurrence_weekdays' => $isWeekdayMonthly ? implode(',', $selectedWeekdays) : null,
                'start_time' => $startTime,
                'end_time' => $endTime,
                'total_price' => $total,
                'deposit' => $deposit,
                'note' => isset($data['notes']) ? trim($data['notes']) : '',
                'created_by' => (int)$currentUser['id'],
                'services' => $serviceItems,
            ], $occurrences);
        } else {
            $result = $this->booking->create([
                'customer_id'    => (int)$customer['id'],
                'pitch_id'       => (int)$pitch['id'],
                'court_number'   => $courtNumber,
                'booking_date'   => $bookingDate,
                'start_time'     => $startTime,
                'end_time'       => $endTime,
                'total_price'    => $total,
                'deposit'        => $deposit,
                'paid_amount'    => 0,
                'payment_method' => 'vnpay',
                'payment_status' => Booking::PAY_UNPAID,
                'status'         => Booking::STATUS_PENDING,
                'note'           => isset($data['notes']) ? trim($data['notes']) : '',
                'created_by'     => (int)$currentUser['id'],
                'services'       => $serviceItems,
            ]);
        }

        unset($_SESSION['old'], $_SESSION['booking_details_checkouts'][$detailsToken]);

        if (!$result['success']) {
            $overlap = $result['overlap'] ?? null;
            if (is_array($overlap)
                && (int)($overlap['created_by'] ?? 0) === (int)$currentUser['id']
                && (string)($overlap['payment_method'] ?? '') === 'vnpay'
                && (string)($overlap['payment_status'] ?? '') === Booking::PAY_UNPAID
                && (string)($overlap['status'] ?? '') === Booking::STATUS_PENDING) {
                $result = [
                    'success' => true,
                    'id' => (int)$overlap['id'],
                    'reuse' => true,
                ];
            } else {
                setFlash('error', $result['error'] ?? 'Đặt sân không thành công');
                redirect('pitches/' . ((int)$pitch['id']) . '?date=' . $bookingDate . '&court=' . $courtNumber);
                return;
            }
        }

        $bookingId = $isMonthly
            ? (int)$result['first_booking_id']
            : (int)$result['id'];
        if (empty($result['reuse'])) {
            $this->sendBookingCreatedNotification((int)$bookingId);
        }
        $checkoutToken = $this->createPaymentCheckoutToken([
            'user_id' => (int)$currentUser['id'],
            'booking_id' => $bookingId,
            'series_id' => $isMonthly ? (int)$result['series_id'] : null,
            'booking_ids' => $isMonthly
                ? array_map('intval', $result['booking_ids'])
                : [$bookingId],
            'pitch_id' => (int)$pitch['id'],
            'court_number' => $courtNumber,
            'booking_date' => $bookingDate,
            'booking_month' => $isMonthly ? $bookingStartDate : null,
            'booking_end_date' => $isMonthly ? $bookingPeriodEndDate : null,
            'recurrence_type' => $isWeekdayMonthly ? 'weekdays' : 'daily_30',
            'booking_weekday_labels' => array_map(
                static fn ($weekday) => self::WEEKDAY_LABELS[(int)$weekday],
                $selectedWeekdays
            ),
            'booking_weekday_time_labels' => $weekdayTimeLabels,
            'start_time' => substr($startTime, 0, 5),
            'end_time' => substr($endTime, 0, 5),
            'booking_count' => $isMonthly ? count($occurrenceDates) : 1,
            'total_price' => $total,
            'deposit' => $deposit,
        ]);

        redirect('bookings/payment/' . $checkoutToken);
    }

    private function createPaymentCheckoutToken(array $checkout): string
    {
        foreach ($_SESSION['booking_payment_checkouts'] ?? [] as $existingToken => $existingCheckout) {
            if (!is_array($existingCheckout)
                || (int)($existingCheckout['created_at'] ?? 0) < time() - self::CHECKOUT_TTL_SECONDS) {
                unset($_SESSION['booking_payment_checkouts'][$existingToken]);
            }
        }

        $token = bin2hex(random_bytes(16));
        $checkout['created_at'] = time();
        $_SESSION['booking_payment_checkouts'][$token] = $checkout;
        return $token;
    }

    public function bookingDetails($token)
    {
        $currentUser = $this->user->getActiveUser();
        if (!$currentUser || ($currentUser['role'] ?? '') !== 'USER') {
            setFlash('error', 'Vui lòng đăng nhập tài khoản khách hàng để nhập thông tin đặt sân.');
            redirect('login');
            return;
        }
        if (!$this->user->isEmailVerified((int)$currentUser['id'])) {
            setFlash('error', 'Bạn cần xác thực email trong trang Thông tin tài khoản trước khi đặt sân.');
            redirect('my-account');
            return;
        }

        $checkout = $_SESSION['booking_details_checkouts'][$token] ?? null;
        if (!is_array($checkout)
            || (int)($checkout['user_id'] ?? 0) !== (int)$currentUser['id']
            || (int)($checkout['created_at'] ?? 0) < time() - self::CHECKOUT_TTL_SECONDS) {
            unset($_SESSION['booking_details_checkouts'][$token]);
            setFlash('error', 'Phiên đặt sân không hợp lệ hoặc đã hết hạn. Vui lòng chọn khung giờ lại.');
            redirect('/');
            return;
        }

        $data = $checkout['data'];
        $pitch = $this->pitch->find((int)$data['pitch_id']);
        if (!$pitch || $pitch['status'] !== 'active') {
            unset($_SESSION['booking_details_checkouts'][$token]);
            setFlash('error', 'Sân không còn nhận đặt. Vui lòng chọn sân khác.');
            redirect('/');
            return;
        }

        $date = in_array($data['booking_mode'], ['monthly', 'monthly_weekdays'], true)
            ? $data['booking_start_date']
            : $data['booking_date'];
        return view('bookings.details', [
            'token' => (string)$token,
            'expiresAt' => (int)$checkout['created_at'] + self::CHECKOUT_TTL_SECONDS,
            'pitch' => $pitch,
            'bookingMode' => $data['booking_mode'],
            'bookingDate' => $date,
            'bookingStartDate' => $data['booking_start_date'] ?? null,
            'bookingEndDate' => $data['booking_end_date'] ?? null,
            'bookingCount' => (int)($data['booking_count'] ?? 1),
            'bookingWeekdayLabels' => $data['booking_weekday_labels'] ?? [],
            'bookingWeekdayTimeLabels' => $data['booking_weekday_time_labels'] ?? [],
            'courtNumber' => (int)$data['court_number'],
            'startTime' => $data['start_time'],
            'endTime' => $data['end_time'],
            'total' => $data['total_price'] ?? 0,
            'deposit' => $data['deposit'] ?? 0,
            'currentUser' => $currentUser,
            'success' => getFlash('success'),
            'error' => getFlash('error'),
            'notificationCount' => $this->notification->unreadCount((int)$currentUser['id']),
            'old' => $_SESSION['old'] ?? [],
        ]);
    }

    public function bookingPayment($token)
    {
        $currentUser = $this->user->getActiveUser();
        if (!$currentUser || ($currentUser['role'] ?? '') !== 'USER') {
            setFlash('error', 'Vui lòng đăng nhập tài khoản khách hàng để thanh toán.');
            redirect('login');
            return;
        }

        $checkout = $this->getBookingPaymentCheckout((string)$token, (int)$currentUser['id']);
        if (!$checkout) {
            setFlash('error', 'Phiên thanh toán không hợp lệ hoặc đã hết hạn. Vui lòng kiểm tra lịch sử đặt sân.');
            redirect('my-bookings');
            return;
        }

        $booking = $this->booking->find((int)$checkout['booking_id']);
        return view('bookings.payment', [
            'token' => (string)$token,
            'expiresAt' => (int)$checkout['created_at'] + self::CHECKOUT_TTL_SECONDS,
            'checkout' => $checkout,
            'booking' => $booking,
            'currentUser' => $currentUser,
            'success' => getFlash('success'),
            'error' => getFlash('error'),
            'notificationCount' => $this->notification->unreadCount((int)$currentUser['id']),
        ]);
    }

    public function bookingPaymentContinue($token)
    {
        $currentUser = $this->user->getActiveUser();
        if (!$currentUser || ($currentUser['role'] ?? '') !== 'USER') {
            setFlash('error', 'Vui lòng đăng nhập tài khoản khách hàng để thanh toán.');
            redirect('login');
            return;
        }
        if (!isValidCsrfToken($_POST['_csrf_token'] ?? null)) {
            setFlash('error', 'Phiên yêu cầu không hợp lệ hoặc đã hết hạn.');
            redirect('my-bookings');
            return;
        }

        $checkout = $this->getBookingPaymentCheckout((string)$token, (int)$currentUser['id']);
        if (!$checkout) {
            setFlash('error', 'Phiên thanh toán không hợp lệ hoặc đã hết hạn. Vui lòng kiểm tra lịch sử đặt sân.');
            redirect('my-bookings');
            return;
        }

        $paymentMethod = $_POST['payment_method'] ?? '';
        if (!is_string($paymentMethod) || !in_array($paymentMethod, ['bank', 'qr'], true)) {
            setFlash('error', 'Vui lòng chọn phương thức thanh toán hợp lệ.');
            redirect('bookings/payment/' . $token);
            return;
        }

        try {
            $vnpay = new Vnpay();
        } catch (\RuntimeException $e) {
            setFlash('error', $e->getMessage());
            redirect('bookings/payment/' . $token);
            return;
        }

        $seriesId = $checkout['series_id'] ? (int)$checkout['series_id'] : null;
        try {
            $paymentReference = $seriesId ? 'M' . $seriesId : (string)$checkout['booking_id'];
            $paymentRequest = $vnpay->createPaymentRequest(
                $paymentReference,
                (float)$checkout['deposit'],
                $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
                $seriesId
                    ? 'Dat coc lich san thang #' . $seriesId
                    : 'Dat coc don san #' . (int)$checkout['booking_id'],
                $paymentMethod === 'bank' ? 'VNBANK' : 'VNPAYQR'
            );
            $savedReferences = $this->booking->saveVnpayReference(
                (int)$checkout['booking_id'],
                $seriesId,
                $paymentRequest['txn_ref'],
                $paymentRequest['create_date']
            );
            if ($savedReferences < 1) {
                throw new \RuntimeException('Không lưu được mã giao dịch VNPay cho đơn đặt sân.');
            }
        } catch (\Throwable $e) {
            $this->logError(
                'VNPay payment URL error for booking #' . (int)$checkout['booking_id'] . ': ' . $e->getMessage()
            );
            foreach ($checkout['booking_ids'] as $seriesBookingId) {
                $this->booking->cancel((int)$seriesBookingId, 'Không khởi tạo được thanh toán VNPay');
            }
            unset($_SESSION['booking_payment_checkouts'][$token]);
            setFlash('error', 'Không thể khởi tạo giao dịch VNPay. Vui lòng thử lại hoặc liên hệ quản lý.');
            redirect(
                'pitches/' . (int)$checkout['pitch_id']
                . '?date=' . urlencode($checkout['booking_date'])
                . '&court=' . (int)$checkout['court_number']
            );
            return;
        }

        unset($_SESSION['booking_payment_checkouts'][$token]);
        header('Location: ' . $paymentRequest['url']);
        exit;
    }

    public function cancelBookingPayment($token)
    {
        $currentUser = $this->user->getActiveUser();
        if (!$currentUser || ($currentUser['role'] ?? '') !== 'USER') {
            setFlash('error', 'Vui lòng đăng nhập tài khoản khách hàng để hủy đặt cọc.');
            redirect('login');
            return;
        }
        if ($_SERVER['REQUEST_METHOD'] !== 'POST'
            || !isValidCsrfToken($_POST['_csrf_token'] ?? null)) {
            setFlash('error', 'Phiên yêu cầu không hợp lệ hoặc đã hết hạn.');
            redirect('my-bookings');
            return;
        }

        $checkout = $_SESSION['booking_payment_checkouts'][$token] ?? null;
        if (!is_array($checkout)
            || (int)($checkout['user_id'] ?? 0) !== (int)$currentUser['id']) {
            setFlash('error', 'Phiên đặt cọc không hợp lệ. Vui lòng kiểm tra lịch sử đặt sân.');
            redirect('my-bookings');
            return;
        }

        $bookingIds = array_values(array_unique(array_map(
            'intval',
            is_array($checkout['booking_ids'] ?? null) ? $checkout['booking_ids'] : []
        )));
        if (!$bookingIds) {
            setFlash('error', 'Không tìm thấy đơn đặt sân cần hủy.');
            redirect('my-bookings');
            return;
        }

        $seriesId = (int)($checkout['series_id'] ?? 0);
        foreach ($bookingIds as $bookingId) {
            $booking = $this->booking->find($bookingId);
            if (!$booking
                || (int)$booking['created_by'] !== (int)$currentUser['id']
                || (int)$booking['pitch_id'] !== (int)($checkout['pitch_id'] ?? 0)
                || !in_array($booking['status'], [Booking::STATUS_PENDING, Booking::STATUS_CANCELLED], true)
                || ($seriesId > 0 && (int)($booking['series_id'] ?? 0) !== $seriesId)
                || $booking['payment_status'] !== Booking::PAY_UNPAID) {
                setFlash('error', 'Đơn đã được thanh toán hoặc không còn ở trạng thái có thể hủy.');
                redirect('my-bookings');
                return;
            }
        }

        if ($seriesId > 0) {
            $series = $this->booking->findSeries($seriesId);
            if (!$series
                || (int)$series['pitch_id'] !== (int)($checkout['pitch_id'] ?? 0)
                || $series['payment_status'] !== Booking::PAY_UNPAID) {
                setFlash('error', 'Lịch đặt tháng đã được thanh toán hoặc không còn ở trạng thái có thể hủy.');
                redirect('my-bookings');
                return;
            }
        }

        if (!$this->cancelUnpaidBookings($bookingIds, 'Khách hủy trước khi đặt cọc VNPay')) {
            setFlash('error', 'Không thể hủy đơn đặt sân. Vui lòng thử lại hoặc liên hệ quản lý.');
            redirect('bookings/payment/' . $token);
            return;
        }

        unset($_SESSION['booking_payment_checkouts'][$token]);
        setFlash('success', 'Đã hủy đặt cọc; khung giờ đã được mở lại.');
        redirect(
            'pitches/' . (int)$checkout['pitch_id']
            . '?date=' . urlencode((string)$checkout['booking_date'])
            . '&court=' . (int)$checkout['court_number']
        );
    }

    private function cancelUnpaidBookings(array $bookingIds, string $reason): bool
    {
        foreach ($bookingIds as $bookingId) {
            $booking = $this->booking->find((int)$bookingId);
            if (!$booking) {
                $this->logError('Unable to cancel missing unpaid booking #' . (int)$bookingId);
                return false;
            }
            if ($booking['status'] === Booking::STATUS_CANCELLED
                && $booking['payment_status'] === Booking::PAY_UNPAID) {
                continue;
            }
            if ($booking['status'] !== Booking::STATUS_PENDING
                || $booking['payment_status'] !== Booking::PAY_UNPAID) {
                return false;
            }

            $result = $this->booking->cancel((int)$bookingId, $reason, false, true);
            if (!$result['success']) {
                $this->logError(
                    'Unable to cancel unpaid booking #' . (int)$bookingId . ': '
                    . ($result['error'] ?? 'Unknown cancellation error')
                );
                return false;
            }
        }

        return true;
    }

    /**
     * Gửi email hóa đơn + thông tin đặt sân sau khi khách thanh toán thành công.
     * Không được phép làm gián đoạn luồng thanh toán nên mọi lỗi đều chỉ ghi log.
     *
     * @param bool $defer  true: đẩy vào hàng đợi shutdown (dành cho IPN, phản hồi VNPay nhanh).
     *                      false: gửi đồng bộ (dành cho vnpay-return của trình duyệt).
     */
    private function sendPaymentConfirmationEmail(
        int $bookingId,
        ?string $transactionRef = null,
        ?string $transactionNo = null,
        bool $defer = false
    ): void {
        $send = static function () use ($bookingId, $transactionRef, $transactionNo): void {
            try {
                (new BookingNotifier())->notifyPaid($bookingId, $transactionRef, $transactionNo);
            } catch (\Throwable $e) {
                error_log(
                    'Không gửi được email xác nhận thanh toán cho đơn #' . $bookingId
                    . ': ' . $e->getMessage()
                );
            }
        };

        if ($defer) {
            // Phản hồi VNPay (IPN) cần được trả về ngay; gửi mail sau khi output được đẩy đi.
            register_shutdown_function(static function () use ($send): void {
                if (function_exists('fastcgi_finish_request')) {
                    fastcgi_finish_request();
                }
                $send();
            });

            return;
        }

        $send();
    }

    /**
     * Gửi email thông báo đơn đặt sân mới (gửi ngay khi khách tạo đơn, chưa cần thanh toán).
     * Mọi lỗi chỉ ghi log, không làm gián đoạn luồng đặt sân.
     */
    private function sendBookingCreatedNotification(int $bookingId): void
    {
        // Email là tác vụ phụ; không gọi SMTP trong luồng chuyển sang thanh toán
        // để redirect phản hồi ngay lập tức. Email xác nhận cọc vẫn được xử lý riêng.
    }

    private function getBookingPaymentCheckout(string $token, int $userId): ?array
    {
        $checkout = $_SESSION['booking_payment_checkouts'][$token] ?? null;
        if (!is_array($checkout) || (int)($checkout['user_id'] ?? 0) !== $userId) {
            unset($_SESSION['booking_payment_checkouts'][$token]);
            return null;
        }
        $expiresAt = (int)($checkout['created_at'] ?? 0) + self::CHECKOUT_TTL_SECONDS;
        if ($expiresAt < time()) {
            $bookingIds = array_values(array_unique(array_map(
                'intval',
                is_array($checkout['booking_ids'] ?? null) ? $checkout['booking_ids'] : []
            )));
            $this->cancelUnpaidBookings($bookingIds, 'Phiên thanh toán đặt cọc đã hết 5 phút');
            unset($_SESSION['booking_payment_checkouts'][$token]);
            return null;
        }

        $booking = $this->booking->find((int)($checkout['booking_id'] ?? 0));
        if (!$booking
            || (int)$booking['created_by'] !== $userId
            || (int)$booking['pitch_id'] !== (int)($checkout['pitch_id'] ?? 0)
            || $booking['status'] !== Booking::STATUS_PENDING
            || $booking['payment_status'] !== Booking::PAY_UNPAID) {
            unset($_SESSION['booking_payment_checkouts'][$token]);
            return null;
        }

        $seriesId = (int)($checkout['series_id'] ?? 0);
        if ($seriesId > 0) {
            $series = $this->booking->findSeries($seriesId);
            if (!$series
                || (int)$booking['series_id'] !== $seriesId
                || $series['payment_status'] !== Booking::PAY_UNPAID) {
                unset($_SESSION['booking_payment_checkouts'][$token]);
                return null;
            }
            $checkout['deposit'] = (float)$series['deposit'];
            $checkout['total_price'] = (float)$series['total_price'];
        } else {
            $checkout['deposit'] = (float)$booking['deposit'];
            $checkout['total_price'] = (float)$booking['total_price'];
        }

        $checkout['pitch_name'] = $booking['pitch_name'] ?? 'Sân bóng';
        return $checkout;
    }

    public function vnpayReturn()
    {
        try {
            $vnpay = new Vnpay();
        } catch (\RuntimeException $e) {
            setFlash('error', $e->getMessage());
            redirect('/');
            return;
        }

        if (!$vnpay->verifyCallback($_GET)) {
            setFlash('error', 'Chữ ký phản hồi VNPay không hợp lệ; chưa ghi nhận thanh toán.');
            redirect('/');
            return;
        }

        $transactionRef = (string)($_GET['vnp_TxnRef'] ?? '');
        if (!preg_match('/^(M)?([1-9][0-9]*)_[0-9]{14}[0-9]{4}$/', $transactionRef, $matches)) {
            setFlash('error', 'Mã giao dịch VNPay không hợp lệ.');
            redirect('/');
            return;
        }

        $isMonthly = ($matches[1] ?? '') === 'M';
        $referenceId = (int)$matches[2];
        $series = $isMonthly ? $this->booking->findSeries($referenceId) : null;
        $bookingId = $isMonthly
            ? ($series ? $this->booking->getSeriesFirstBookingId($referenceId) : null)
            : $referenceId;
        $booking = $bookingId ? $this->booking->find($bookingId) : null;
        $expectedAmount = $isMonthly
            ? ($series ? (int)$series['deposit'] * 100 : 0)
            : ($booking ? (int)$booking['deposit'] * 100 : 0);
        if (!$booking || ($isMonthly && !$series)
            || (int)($_GET['vnp_Amount'] ?? 0) !== $expectedAmount) {
            setFlash('error', 'Số tiền phản hồi không khớp với tiền đặt cọc; chưa ghi nhận thanh toán.');
            if ($bookingId) {
                redirect('bookings/success/' . $bookingId);
            } else {
                redirect('/');
            }
            return;
        }

        if (($_GET['vnp_ResponseCode'] ?? '') === '00' && ($_GET['vnp_TransactionStatus'] ?? '') === '00') {
            $transactionNo = isset($_GET['vnp_TransactionNo']) && ctype_digit((string)$_GET['vnp_TransactionNo'])
                ? (string)$_GET['vnp_TransactionNo']
                : null;
            $payment = $isMonthly
                ? $this->booking->recordSeriesVnpayDeposit($referenceId, $transactionNo)
                : $this->booking->recordVnpayDeposit($bookingId, $transactionNo, $transactionRef);
            if (!$payment['success']) {
                setFlash('error', $payment['error']);
            } else {
                setFlash('success', 'Thanh toán tiền đặt cọc VNPay thành công.');
                $this->notification->createForBookingOwner(
                    (int)$bookingId,
                    'payment',
                    'Đặt cọc thành công',
                    'VNPay đã xác nhận tiền đặt cọc cho đơn #' . (int)$bookingId
                        . '; lịch đặt sân đã được tự động xác nhận.',
                    'payment:booking:' . (int)$bookingId
                );
                if (!empty($payment['first_confirmation'])) {
                    $this->sendPaymentConfirmationEmail((int)$bookingId, $transactionRef, $transactionNo);
                }
            }
        } else {
            $reason = 'VNPay từ chối thanh toán (mã phản hồi '
                . (string)($_GET['vnp_ResponseCode'] ?? 'không rõ') . ').';
            $failureRecorded = true;
            try {
                if ($isMonthly) {
                    $this->booking->recordFailedVnpaySeriesPayment(
                        $referenceId,
                        (float)$series['deposit'],
                        $transactionRef,
                        $reason
                    );
                } else {
                    $this->booking->recordFailedVnpayPayment(
                        (int)$bookingId,
                        (float)$booking['deposit'],
                        $transactionRef,
                        $reason
                    );
                }
            } catch (\Throwable $e) {
                error_log('Unable to record failed VNPay payment: ' . $e->getMessage());
                $failureRecorded = false;
            }

            $bookingIds = $isMonthly
                ? $this->booking->getSeriesBookingIds($referenceId)
                : [(int)$bookingId];
            if (!$this->cancelUnpaidBookings($bookingIds, $reason)) {
                setFlash('error', 'Giao dịch VNPay chưa thành công; không thể hủy an toàn đơn đặt sân. Vui lòng liên hệ quản lý.');
                redirect('bookings/success/' . $bookingId);
                return;
            }
            setFlash('error', $failureRecorded
                ? 'Giao dịch VNPay chưa thành công. Đơn đặt sân đã được hủy và khung giờ được mở lại.'
                : 'Đơn đặt sân đã được hủy và khung giờ được mở lại, nhưng không ghi được lịch sử giao dịch. Vui lòng báo quản trị viên.');
        }

        if (($_GET['vnp_ResponseCode'] ?? '') !== '00' || ($_GET['vnp_TransactionStatus'] ?? '') !== '00') {
            redirect(
                'pitches/' . (int)$booking['pitch_id']
                . '?date=' . urlencode((string)$booking['booking_date'])
                . '&court=' . (int)$booking['court_number']
            );
            return;
        }
        redirect('bookings/success/' . $bookingId);
    }

    public function vnpayIpn()
    {
        header('Content-Type: application/json; charset=utf-8');
        try {
            $vnpay = new Vnpay();
        } catch (\RuntimeException $e) {
            http_response_code(503);
            echo json_encode(['RspCode' => '99', 'Message' => 'VNPay chưa được cấu hình']);
            return;
        }

        if (!$vnpay->verifyCallback($_GET)) {
            echo json_encode(['RspCode' => '97', 'Message' => 'Invalid signature']);
            return;
        }

        $transactionRef = (string)($_GET['vnp_TxnRef'] ?? '');
        if (!preg_match('/^(M)?([1-9][0-9]*)_[0-9]{14}[0-9]{4}$/', $transactionRef, $matches)) {
            echo json_encode(['RspCode' => '01', 'Message' => 'Order not found']);
            return;
        }

        $isMonthly = ($matches[1] ?? '') === 'M';
        $referenceId = (int)$matches[2];
        $series = $isMonthly ? $this->booking->findSeries($referenceId) : null;
        $bookingId = $isMonthly
            ? ($series ? $this->booking->getSeriesFirstBookingId($referenceId) : null)
            : $referenceId;
        $booking = $bookingId ? $this->booking->find($bookingId) : null;
        if (!$booking) {
            echo json_encode(['RspCode' => '01', 'Message' => 'Order not found']);
            return;
        }
        $expectedAmount = $isMonthly
            ? (int)($series['deposit'] ?? 0) * 100
            : (int)$booking['deposit'] * 100;
        if (($isMonthly && !$series) || (int)($_GET['vnp_Amount'] ?? 0) !== $expectedAmount) {
            echo json_encode(['RspCode' => '04', 'Message' => 'Invalid amount']);
            return;
        }
        if (($_GET['vnp_ResponseCode'] ?? '') !== '00' || ($_GET['vnp_TransactionStatus'] ?? '') !== '00') {
            $reason = 'VNPay từ chối thanh toán (mã phản hồi '
                . (string)($_GET['vnp_ResponseCode'] ?? 'không rõ') . ').';
            $failureRecorded = true;
            try {
                if ($isMonthly) {
                    $this->booking->recordFailedVnpaySeriesPayment(
                        $referenceId,
                        (float)$series['deposit'],
                        $transactionRef,
                        $reason
                    );
                } else {
                    $this->booking->recordFailedVnpayPayment(
                        (int)$bookingId,
                        (float)$booking['deposit'],
                        $transactionRef,
                        $reason
                    );
                }
            } catch (\Throwable $e) {
                error_log('Unable to record failed VNPay IPN: ' . $e->getMessage());
                $failureRecorded = false;
            }

            $bookingIds = $isMonthly
                ? $this->booking->getSeriesBookingIds($referenceId)
                : [(int)$bookingId];
            if (!$this->cancelUnpaidBookings($bookingIds, $reason)) {
                echo json_encode(['RspCode' => '99', 'Message' => 'Could not release unpaid booking']);
                return;
            }
            if (!$failureRecorded) {
                echo json_encode(['RspCode' => '99', 'Message' => 'Booking released but payment attempt was not recorded']);
                return;
            }
            echo json_encode(['RspCode' => '00', 'Message' => 'Payment failed recorded and booking released']);
            return;
        }
        $paymentStatus = $isMonthly ? $series['payment_status'] : $booking['payment_status'];
        if ($paymentStatus === Booking::PAY_DEPOSIT
            || $paymentStatus === Booking::PAY_PARTIAL
            || $paymentStatus === Booking::PAY_PAID) {
            echo json_encode(['RspCode' => '02', 'Message' => 'Order already confirmed']);
            return;
        }
        $transactionNo = isset($_GET['vnp_TransactionNo']) && ctype_digit((string)$_GET['vnp_TransactionNo'])
            ? (string)$_GET['vnp_TransactionNo']
            : null;
        $payment = $isMonthly
            ? $this->booking->recordSeriesVnpayDeposit($referenceId, $transactionNo)
            : $this->booking->recordVnpayDeposit($bookingId, $transactionNo, $transactionRef);
        if (!$payment['success']) {
            echo json_encode(['RspCode' => '99', 'Message' => 'Could not update payment']);
            return;
        }
        $this->notification->createForBookingOwner(
            (int)$bookingId,
            'payment',
            'Đặt cọc thành công',
            'VNPay đã xác nhận tiền đặt cọc cho đơn #' . (int)$bookingId
                . '; lịch đặt sân đã được tự động xác nhận.',
            'payment:booking:' . (int)$bookingId
        );
        if (!empty($payment['first_confirmation'])) {
            $this->sendPaymentConfirmationEmail(
                (int)$bookingId,
                $transactionRef,
                $transactionNo,
                true // defer: gửi mail sau khi đã trả lời VNPay để không chặn phản hồi
            );
        }
        echo json_encode(['RspCode' => '00', 'Message' => 'Confirm Success']);
    }

    public function myBookings()
    {
        $currentUser = $this->user->getActiveUser();
        if (!$currentUser || ($currentUser['role'] ?? '') !== 'USER') {
            setFlash('error', 'Vui lòng đăng nhập tài khoản khách hàng để xem đơn đặt sân.');
            redirect('login');
            return;
        }

        $bookings = $this->booking->getForUser((int)$currentUser['id']);
        $seriesSeen = [];
        $bookings = array_values(array_filter($bookings, static function (array $booking) use (&$seriesSeen): bool {
            $seriesId = (int)($booking['series_id'] ?? 0);
            if ($seriesId <= 0) {
                return true;
            }
            if (isset($seriesSeen[$seriesId])) {
                return false;
            }
            $seriesSeen[$seriesId] = true;
            return true;
        }));
        $serviceRequests = $this->serviceRequest->forCustomer((int)$currentUser['id']);
        $seriesCheckInTokens = [];
        $seriesDateRanges = [];
        $monthlyQrAssigned = [];
        foreach ($bookings as &$booking) {
            $booking['checkin_token'] = null;
            $booking['checkin_is_monthly'] = false;
            $booking['checkin_series_range'] = null;

            if ($booking['status'] !== Booking::STATUS_CONFIRMED
                || !in_array($booking['payment_status'], [Booking::PAY_DEPOSIT, Booking::PAY_PARTIAL, Booking::PAY_PAID], true)
                || $booking['booking_date'] < date('Y-m-d')) {
                continue;
            }

            if (!empty($booking['series_id'])) {
                $seriesId = (int)$booking['series_id'];
                if (!array_key_exists($seriesId, $seriesCheckInTokens)) {
                    $seriesCheckInTokens[$seriesId] = $this->booking->getOrCreateSeriesCheckInToken(
                        $seriesId,
                        (int)$currentUser['id']
                    );
                    $seriesDateRanges[$seriesId] = $this->booking->getSeriesDateRange($seriesId);
                }

                if (!isset($monthlyQrAssigned[$seriesId])) {
                    $booking['checkin_token'] = $seriesCheckInTokens[$seriesId];
                    $booking['checkin_is_monthly'] = true;
                    $booking['checkin_series_range'] = $seriesDateRanges[$seriesId];
                    $monthlyQrAssigned[$seriesId] = true;
                }
                continue;
            }

            $booking['checkin_token'] = $this->booking->getOrCreateCheckInToken(
                (int)$booking['id'],
                (int)$currentUser['id']
            );
        }
        unset($booking);

        return view('bookings.index', [
            'bookings' => $bookings,
            'availableServices' => $this->service->getActive(),
            'serviceRequests' => $serviceRequests,
            'cancellationRequests' => $this->cancellationRequest->forCustomer((int)$currentUser['id']),
            'success' => getFlash('success'),
            'error' => getFlash('error'),
            'currentUser' => $currentUser,
            'notificationCount' => $this->notification->unreadCount((int)$currentUser['id']),
        ]);
    }

    public function myAccount()
    {
        $currentUser = $this->user->getActiveUser();
        if (!$currentUser || ($currentUser['role'] ?? '') !== 'USER') {
            setFlash('error', 'Vui lòng đăng nhập tài khoản khách hàng để xem thông tin tài khoản.');
            redirect('login');
            return;
        }

        return view('account.profile', [
            'currentUser' => $currentUser,
            'success' => getFlash('success'),
            'error' => getFlash('error'),
            'emailVerified' => $this->user->isEmailVerified((int)$currentUser['id']),
            'pendingEmail' => $currentUser['pending_email'] ?? null,
            'notificationCount' => $this->notification->unreadCount((int)$currentUser['id']),
        ]);
    }

    public function requestEmailVerification()
    {
        $currentUser = $this->user->getActiveUser();
        if (!$currentUser || ($currentUser['role'] ?? '') !== 'USER') {
            setFlash('error', 'Vui lòng đăng nhập tài khoản khách hàng để cập nhật email.');
            redirect('login');
            return;
        }
        if ($_SERVER['REQUEST_METHOD'] !== 'POST'
            || !isValidCsrfToken($_POST['_csrf_token'] ?? null)) {
            setFlash('error', 'Phiên yêu cầu không hợp lệ hoặc đã hết hạn. Vui lòng thử lại.');
            redirect('my-account');
            return;
        }

        $email = is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';
        if ($email === '' || mb_strlen($email) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            setFlash('error', 'Vui lòng nhập địa chỉ email hợp lệ không quá 100 ký tự.');
            redirect('my-account');
            return;
        }
        if ($this->user->emailExists($email, (int)$currentUser['id'])) {
            setFlash('error', 'Email này đã được dùng cho tài khoản khác.');
            redirect('my-account');
            return;
        }
        if (
            $this->user->isEmailVerified((int)$currentUser['id'])
            && strcasecmp($email, trim((string)$currentUser['email'])) === 0
        ) {
            setFlash('success', 'Email này đã được xác thực.');
            redirect('my-account');
            return;
        }

        $waitSeconds = $this->user->emailVerificationResendWait((int)$currentUser['id']);
        if ($waitSeconds > 0) {
            setFlash('error', 'Vui lòng đợi ' . $waitSeconds . ' giây trước khi gửi lại email xác thực.');
            redirect('my-account');
            return;
        }

        try {
            $sent = (new EmailVerificationService())->send((int)$currentUser['id'], $email);
        } catch (\Throwable $e) {
            error_log('Không thể gửi email xác thực cho tài khoản #' . (int)$currentUser['id'] . ': ' . $e->getMessage());
            $sent = false;
        }

        if ($sent) {
            setFlash('success', 'Đã gửi liên kết xác thực. Hãy mở email và xác thực trong vòng 24 giờ.');
        } else {
            setFlash('error', 'Chưa gửi được email xác thực. Vui lòng kiểm tra cấu hình email và thử lại sau.');
        }
        redirect('my-account');
    }

    public function requestServices($id)
    {
        $currentUser = $this->user->getActiveUser();
        if (!$currentUser || ($currentUser['role'] ?? '') !== 'USER') {
            setFlash('error', 'Vui lòng đăng nhập tài khoản khách hàng để yêu cầu dịch vụ.');
            redirect('login');
            return;
        }
        if ($_SERVER['REQUEST_METHOD'] !== 'POST'
            || !isValidCsrfToken($_POST['_csrf_token'] ?? null)) {
            setFlash('error', 'Phiên yêu cầu không hợp lệ hoặc đã hết hạn.');
            redirect('my-bookings');
            return;
        }

        $items = $_POST['quantity'] ?? [];
        if (!is_array($items)) {
            $items = [];
        }
        $result = $this->serviceRequest->createForCustomer(
            (int)$id,
            (int)$currentUser['id'],
            $items,
            trim((string)($_POST['customer_note'] ?? ''))
        );
        if ($result['success']) {
            setFlash('success', 'Đã gửi yêu cầu dịch vụ đến nhân viên. Vui lòng đợi xác nhận trước khi sử dụng.');
        } else {
            setFlash('error', $result['error']);
        }
        redirect('my-bookings');
    }

    public function rateBooking($id)
    {
        $currentUser = $this->user->getActiveUser();
        if (!$currentUser || ($currentUser['role'] ?? '') !== 'USER') {
            setFlash('error', 'Vui lòng đăng nhập tài khoản khách hàng để đánh giá sân.');
            redirect('login');
            return;
        }
        if ($_SERVER['REQUEST_METHOD'] !== 'POST'
            || !isValidCsrfToken($_POST['_csrf_token'] ?? null)) {
            setFlash('error', 'Phiên yêu cầu không hợp lệ hoặc đã hết hạn.');
            redirect('my-bookings');
            return;
        }

        $rating = filter_var($_POST['rating'] ?? null, FILTER_VALIDATE_INT);
        $comment = trim((string)($_POST['comment'] ?? ''));
        if ($rating === false || $rating < 1 || $rating > 5 || mb_strlen($comment) > 1000) {
            setFlash('error', 'Vui lòng chọn mức đánh giá từ 1 đến 5 sao và nhập nhận xét tối đa 1000 ký tự.');
            redirect('my-bookings');
            return;
        }

        $result = $this->pitchRating->createForCompletedBooking(
            (int)$id,
            (int)$currentUser['id'],
            $rating,
            $comment
        );
        setFlash($result['success'] ? 'success' : 'error', $result['success']
            ? 'Cảm ơn bạn đã đánh giá sân.'
            : $result['error']);
        redirect('my-bookings');
    }

    public function notifications()
    {
        $currentUser = $this->user->getActiveUser();
        if (!$currentUser || ($currentUser['role'] ?? '') !== 'USER') {
            setFlash('error', 'Vui lòng đăng nhập tài khoản khách hàng để xem thông báo.');
            redirect('login');
            return;
        }

        $notifications = $this->notification->forUser((int)$currentUser['id']);
        foreach ($notifications as &$notification) {
            $notification['checkin_token'] = null;
            $notification['checkin_payload'] = null;

            if (($notification['type'] ?? '') !== 'booking_confirmed') {
                continue;
            }

            if (!preg_match('/^booking:status:(\d+):confirmed$/', (string)($notification['dedupe_key'] ?? ''), $matches)) {
                continue;
            }

            $booking = $this->booking->find((int)$matches[1]);
            if (!$booking || ($booking['status'] ?? '') !== Booking::STATUS_CONFIRMED) {
                continue;
            }

            $checkInToken = $this->booking->getOrCreateCheckInToken(
                (int)$booking['id'],
                (int)$currentUser['id']
            );

            if ($checkInToken !== null) {
                $notification['checkin_token'] = $checkInToken;
                $notification['checkin_payload'] = 'BALL247-CHECKIN:' . $checkInToken;
            }
        }
        unset($notification);

        return view('notifications.index', [
            'notifications' => $notifications,
            'unreadCount' => $this->notification->unreadCount((int)$currentUser['id']),
            'notificationCount' => $this->notification->unreadCount((int)$currentUser['id']),
            'success' => getFlash('success'),
            'error' => getFlash('error'),
            'currentUser' => $currentUser,
        ]);
    }

    public function markNotificationRead($id)
    {
        $currentUser = $this->user->getActiveUser();
        if (!$currentUser || ($currentUser['role'] ?? '') !== 'USER') {
            setFlash('error', 'Vui lòng đăng nhập tài khoản khách hàng để quản lý thông báo.');
            redirect('login');
            return;
        }
        if ($_SERVER['REQUEST_METHOD'] !== 'POST'
            || !isValidCsrfToken($_POST['_csrf_token'] ?? null)) {
            setFlash('error', 'Phiên yêu cầu không hợp lệ hoặc đã hết hạn.');
            redirect('notifications');
            return;
        }

        if (!$this->notification->markRead((int)$id, (int)$currentUser['id'])) {
            setFlash('error', 'Thông báo không tồn tại hoặc đã được đọc.');
        }
        redirect('notifications');
    }

    public function deleteNotification($id)
    {
        $currentUser = $this->user->getActiveUser();
        if (!$currentUser || ($currentUser['role'] ?? '') !== 'USER') {
            setFlash('error', 'Vui lòng đăng nhập tài khoản khách hàng để quản lý thông báo.');
            redirect('login');
            return;
        }
        if ($_SERVER['REQUEST_METHOD'] !== 'POST'
            || !isValidCsrfToken($_POST['_csrf_token'] ?? null)) {
            setFlash('error', 'Phiên yêu cầu không hợp lệ hoặc đã hết hạn.');
            redirect('notifications');
            return;
        }

        if (!$this->notification->deleteForUser((int)$id, (int)$currentUser['id'])) {
            setFlash('error', 'Thông báo không tồn tại hoặc không thể xóa.');
            redirect('notifications');
            return;
        }

        setFlash('success', 'Đã xóa thông báo.');
        redirect('notifications');
    }

    public function markAllNotificationsRead()
    {
        $currentUser = $this->user->getActiveUser();
        if (!$currentUser || ($currentUser['role'] ?? '') !== 'USER') {
            setFlash('error', 'Vui lòng đăng nhập tài khoản khách hàng để quản lý thông báo.');
            redirect('login');
            return;
        }
        if ($_SERVER['REQUEST_METHOD'] !== 'POST'
            || !isValidCsrfToken($_POST['_csrf_token'] ?? null)) {
            setFlash('error', 'Phiên yêu cầu không hợp lệ hoặc đã hết hạn.');
            redirect('notifications');
            return;
        }

        $this->notification->markAllRead((int)$currentUser['id']);
        setFlash('success', 'Đã đánh dấu tất cả thông báo là đã đọc.');
        redirect('notifications');
    }

    public function requestCancellation($id)
    {
        $currentUser = $this->user->getActiveUser();
        if (!$currentUser || ($currentUser['role'] ?? '') !== 'USER') {
            setFlash('error', 'Vui lòng đăng nhập tài khoản khách hàng để gửi yêu cầu hủy.');
            redirect('login');
            return;
        }
        if ($_SERVER['REQUEST_METHOD'] !== 'POST'
            || !isValidCsrfToken($_POST['_csrf_token'] ?? null)) {
            setFlash('error', 'Phiên yêu cầu không hợp lệ hoặc đã hết hạn.');
            redirect('my-bookings');
            return;
        }

        $reason = trim((string)($_POST['request_reason'] ?? ''));
        if ($reason === '' || mb_strlen($reason) > 500) {
            setFlash('error', 'Vui lòng nhập lý do hủy (tối đa 500 ký tự).');
            redirect('my-bookings');
            return;
        }

        $result = $this->cancellationRequest->createForCustomer(
            (int)$id,
            (int)$currentUser['id'],
            $reason
        );
        if ($result['success']) {
            $this->notification->createForUser(
                (int)$currentUser['id'],
                'cancellation',
                'Đã tiếp nhận yêu cầu hủy',
                'Yêu cầu hủy đơn #' . (int)$id . ' đã được gửi đến quản lý.',
                route('my-bookings'),
                'cancellation:request:' . (int)$result['id'] . ':created'
            );
        }
        setFlash($result['success'] ? 'success' : 'error', $result['success']
            ? 'Đã gửi yêu cầu hủy. Quản lý sẽ xem xét và xử lý tiền cọc.'
            : $result['error']);
        redirect('my-bookings');
    }

    public function bookingSuccess($id)
    {
        $booking = $this->booking->find($id);
        if (!$booking) {
            redirect404();
            return;
        }

        $success = getFlash('success');
        $error   = getFlash('error');
        $series = !empty($booking['series_id'])
            ? $this->booking->findSeries((int)$booking['series_id'])
            : null;
        $seriesRange = $series
            ? $this->booking->getSeriesDateRange((int)$series['id'])
            : null;
        $seriesWeekdayLabels = $series
            ? Booking::formatWeekdayList($series['recurrence_weekdays'] ?? null)
            : [];
        $seriesSummary = $series
            ? $this->booking->getSeriesSummary([(int)$series['id']])[(int)$series['id']] ?? null
            : null;
        $currentUser = $this->user->getActiveUser();

        return view('bookings.success', [
            'booking' => $booking,
            'bookingServices' => $this->bookingService->allByBooking((int)$booking['id']),
            'series' => $series,
            'seriesRange' => $seriesRange,
            'seriesWeekdayLabels' => $seriesWeekdayLabels,
            'seriesWeekdayTimeSlots' => $seriesSummary['weekday_time_slots'] ?? [],
            'success' => $success,
            'error'   => $error,
            'currentUser' => $currentUser,
            'notificationCount' => ($currentUser['role'] ?? '') === 'USER'
                ? $this->notification->unreadCount((int)$currentUser['id'])
                : 0,
        ]);
    }
}
