<?php

namespace App\Controllers\Admin;

use App\Controller;
use App\Models\Booking;
use App\Models\BookingService;
use App\Models\ServiceRequest;
use App\Models\Service;
use App\Models\ServiceSale;
use App\Models\Customer;
use App\Models\CancellationRequest;
use App\Models\Notification;
use App\Models\Pitch;
use App\Models\PitchMerge;
use App\Models\PitchLock;
use App\Models\TimeSlot;
use App\Models\User;
use App\Services\BookingNotifier;
use Rakit\Validation\Validator;

class BookingController extends Controller
{
    protected $booking;
    protected $bookingService;
    protected $customer;
    protected $pitch;
    protected $timeSlot;
    protected $user;
    protected $validator;
    protected $pitchLock;
    protected $cancellationRequest;
    protected $notification;
    protected $serviceRequest;
    protected $serviceSale;
    protected $service;

    public function __construct()
    {
        $this->booking   = new Booking();
        $this->bookingService = new BookingService();
        $this->customer  = new Customer();
        $this->pitch     = new Pitch();
        $this->timeSlot  = new TimeSlot();
        $this->user      = new User();
        $this->pitchLock = new PitchLock();
        $this->cancellationRequest = new CancellationRequest();
        $this->notification = new Notification();
        $this->serviceRequest = new ServiceRequest();
        $this->serviceSale = new ServiceSale();
        $this->service = new Service();
        $this->validator = new Validator();

        if (session_status() === PHP_SESSION_NONE) session_start();

        $uri  = $_SERVER['REQUEST_URI'] ?? '';
        $isPublicCheck = str_contains($uri, '/check-overlap');

        if (!$isPublicCheck && !$this->user->canAccessAdmin()) {
            if (!$this->user->getActiveUser()) {
                setFlash('error', 'Vui lòng đăng nhập bằng tài khoản ADMIN để truy cập trang quản lý');
                redirect('login');
            }
            setFlash('error', 'Tài khoản USER không có quyền truy cập trang quản trị.');
            redirect('/');
        }
    }

    protected function currentUserId()
    {
        if (session_status() === PHP_SESSION_NONE) session_start();
        return $_SESSION['auth_user_id'] ?? null;
    }

    protected function currentUser()
    {
        return $this->user->getActiveUser();
    }

    public function cancellationRequests()
    {
        return view('admin.bookings.cancellation_requests', [
            'requests' => $this->cancellationRequest->allForAdmin(),
            'success' => getFlash('success'),
            'error' => getFlash('error'),
            'currentUser' => $this->currentUser(),
        ]);
    }

    public function payments()
    {
        $filters = [
            'q' => trim((string)($_GET['q'] ?? '')),
            'status' => (string)($_GET['status'] ?? ''),
            'method' => (string)($_GET['method'] ?? ''),
            'from_date' => (string)($_GET['from_date'] ?? ''),
            'to_date' => (string)($_GET['to_date'] ?? ''),
        ];
        foreach (['from_date', 'to_date'] as $dateField) {
            if ($filters[$dateField] !== ''
                && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $filters[$dateField])) {
                $filters[$dateField] = '';
            }
        }

        return view('admin.bookings.payments', [
            'transactions' => $this->booking->searchPaymentTransactions($filters),
            'summary' => $this->booking->summarizePaymentTransactions($filters),
            'filters' => $filters,
            'payMethods' => Booking::getPaymentMethods(),
            'success' => getFlash('success'),
            'error' => getFlash('error'),
            'currentUser' => $this->currentUser(),
        ]);
    }

    public function monthlyBookings()
    {
        $month = trim((string)($_GET['month'] ?? ''));
        if ($month !== '' && !preg_match('/^\d{4}-\d{2}$/', $month)) {
            $month = '';
        }
        if ($month !== '') {
            [$year, $monthNumber] = array_map('intval', explode('-', $month));
            if (!checkdate($monthNumber, 1, $year)) {
                $month = '';
            }
        }

        $filters = [
            'q' => trim((string)($_GET['q'] ?? '')),
            'month' => $month,
        ];
        $series = $this->booking->monthlySeriesForAdmin($filters);
        foreach ($series as &$item) {
            $item['payment_status'] = Booking::calcPaymentStatus(
                $item['total_price'],
                $item['deposit'],
                $item['paid_amount']
            );
        }
        unset($item);

        return view('admin.bookings.monthly', [
            'series' => $series,
            'filters' => $filters,
            'success' => getFlash('success'),
            'error' => getFlash('error'),
            'currentUser' => $this->currentUser(),
        ]);
    }

    public function monthlyCheckInHistory($seriesId)
    {
        if (!$this->user->canAccessAdmin()) {
            setFlash('error', 'Bạn không có quyền xem lịch sử check-in.');
            redirect('admin/dashboard');
            return;
        }

        $history = $this->booking->monthlySeriesCheckInHistory((int)$seriesId);
        if (!$history) {
            setFlash('error', 'Không tìm thấy gói đặt sân tháng.');
            redirect('admin/monthly-bookings');
            return;
        }

        $date = trim((string)($_GET['date'] ?? ''));
        if ($date !== '') {
            $dateParts = explode('-', $date);
            $validDate = count($dateParts) === 3
                && ctype_digit(implode('', $dateParts))
                && checkdate((int)$dateParts[1], (int)$dateParts[2], (int)$dateParts[0])
                && $date === sprintf(
                    '%04d-%02d-%02d',
                    (int)$dateParts[0],
                    (int)$dateParts[1],
                    (int)$dateParts[2]
                );
            if (!$validDate) {
                $date = '';
                setFlash('error', 'Ngày lọc không hợp lệ. Đang hiển thị toàn bộ lịch.');
            }
        }

        $today = date('Y-m-d');
        foreach ($history['sessions'] as &$session) {
            if (!empty($session['checked_in_at'])
                || in_array($session['status'], [Booking::STATUS_IN_PROGRESS, Booking::STATUS_COMPLETED], true)) {
                $session['attendance_label'] = 'Đã check-in';
                $session['attendance_color'] = 'success';
            } elseif ($session['status'] === Booking::STATUS_CANCELLED) {
                $session['attendance_label'] = 'Đã hủy';
                $session['attendance_color'] = 'secondary';
            } elseif ($session['booking_date'] < $today
                && $session['status'] === Booking::STATUS_CONFIRMED) {
                $session['attendance_label'] = 'Không check-in';
                $session['attendance_color'] = 'danger';
            } elseif ($session['booking_date'] < $today) {
                $session['attendance_label'] = 'Chưa xác nhận';
                $session['attendance_color'] = 'warning';
            } elseif ($session['booking_date'] === $today
                && $session['status'] === Booking::STATUS_CONFIRMED) {
                $session['attendance_label'] = 'Chưa check-in';
                $session['attendance_color'] = 'warning';
            } elseif ($session['status'] === Booking::STATUS_PENDING) {
                $session['attendance_label'] = 'Chờ xác nhận';
                $session['attendance_color'] = 'warning';
            } else {
                $session['attendance_label'] = 'Chưa đến ngày';
                $session['attendance_color'] = 'info';
            }
        }
        unset($session);

        $sessions = $date === ''
            ? $history['sessions']
            : array_values(array_filter(
                $history['sessions'],
                static fn (array $session): bool => $session['booking_date'] === $date
            ));

        return view('admin.bookings.monthly_checkin_history', [
            'history' => $history,
            'sessions' => $sessions,
            'date' => $date,
            'success' => getFlash('success'),
            'error' => getFlash('error'),
            'currentUser' => $this->currentUser(),
        ]);
    }

    public function serviceRequests()
    {
        return view('admin.bookings.service_requests', [
            'requests' => $this->serviceRequest->allForAdmin(),
            'services' => $this->service->getAvailableForBooking(),
            'sales' => $this->serviceSale->recentForAdmin(),
            'success' => getFlash('success'),
            'error' => getFlash('error'),
            'currentUser' => $this->currentUser(),
        ]);
    }

    public function createServiceSale()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST'
            || !isValidCsrfToken($_POST['_csrf_token'] ?? null)) {
            setFlash('error', 'Phiên yêu cầu không hợp lệ hoặc đã hết hạn.');
            redirect('admin/service-requests');
            return;
        }

        $serviceIdValue = $_POST['service_id'] ?? null;
        $quantityValue = $_POST['quantity'] ?? null;
        $serviceId = is_string($serviceIdValue) || is_int($serviceIdValue)
            ? filter_var($serviceIdValue, FILTER_VALIDATE_INT)
            : false;
        $quantity = is_string($quantityValue) || is_int($quantityValue)
            ? filter_var($quantityValue, FILTER_VALIDATE_INT)
            : false;
        $customerName = $_POST['customer_name'] ?? '';
        $customerPhone = $_POST['customer_phone'] ?? '';
        if (!is_string($customerName) || !is_string($customerPhone)) {
            setFlash('error', 'Thông tin khách hàng không hợp lệ.');
            redirect('admin/service-requests');
            return;
        }
        $customerName = trim($customerName);
        $customerPhone = trim($customerPhone);
        $paymentMethod = $_POST['payment_method'] ?? '';
        if (mb_strlen($customerName) > 150 || mb_strlen($customerPhone) > 30) {
            setFlash('error', 'Tên hoặc số điện thoại khách hàng vượt quá giới hạn.');
            redirect('admin/service-requests');
            return;
        }
        if ($serviceId === false || $quantity === false) {
            setFlash('error', 'Vui lòng chọn dịch vụ và nhập số lượng hợp lệ.');
            redirect('admin/service-requests');
            return;
        }
        if (!is_string($paymentMethod) || !in_array($paymentMethod, ['cash', 'banking'], true)) {
            setFlash('error', 'Vui lòng chọn phương thức thanh toán hợp lệ.');
            redirect('admin/service-requests');
            return;
        }

        $admin = $this->currentUser();
        $result = $this->serviceSale->createSale(
            (int)$serviceId,
            (int)$quantity,
            $customerName,
            $customerPhone,
            $paymentMethod,
            (int)$admin['id']
        );
        if (!$result['success']) {
            setFlash('error', $result['error']);
            redirect('admin/service-requests');
            return;
        }

        redirect('admin/service-requests/sales/' . (int)$result['id'] . '/invoice');
    }

    public function addOperatingService($id)
    {
        $redirectAfter = ($_POST['return_to'] ?? '') === 'detail'
            ? 'admin/bookings/' . (int)$id
            : 'admin/pitches/operating';
        if ($_SERVER['REQUEST_METHOD'] !== 'POST'
            || !isValidCsrfToken($_POST['_csrf_token'] ?? null)) {
            setFlash('error', 'Phiên yêu cầu không hợp lệ hoặc đã hết hạn.');
            redirect($redirectAfter);
            return;
        }

        $serviceId = filter_var($_POST['service_id'] ?? null, FILTER_VALIDATE_INT);
        $quantity = filter_var($_POST['quantity'] ?? null, FILTER_VALIDATE_INT);
        if ($serviceId === false || $quantity === false) {
            setFlash('error', 'Vui lòng chọn dịch vụ và nhập số lượng hợp lệ.');
            redirect($redirectAfter);
            return;
        }

        $result = $this->bookingService->addToActiveBooking((int)$id, (int)$serviceId, (int)$quantity);
        if (!$result['success']) {
            setFlash('error', $result['error']);
        } else {
            setFlash('success', 'Đã thêm dịch vụ vào hóa đơn sân. Thành tiền: ' . formatMoney($result['subtotal']));
        }
        $returnTo = (string)($_POST['return_to'] ?? '');
        if ($returnTo === 'detail') {
            redirect('admin/bookings/' . (int)$id);
        } else {
            redirect('admin/pitches/operating');
        }
    }

    public function extendOperatingBooking($id)
    {
        if (!$this->user->canConfirm()) {
            setFlash('error', 'Bạn không có quyền gia hạn lịch đặt sân.');
            redirect('admin/pitches/operating');
            return;
        }
        if ($_SERVER['REQUEST_METHOD'] !== 'POST'
            || !isValidCsrfToken($_POST['_csrf_token'] ?? null)) {
            setFlash('error', 'Phiên yêu cầu không hợp lệ hoặc đã hết hạn.');
            redirect('admin/pitches/operating');
            return;
        }

        $minutes = (int)($_POST['minutes'] ?? 60);
        $result = $this->booking->extendActiveBooking(
            (int)$id,
            (int)$this->currentUserId(),
            $minutes
        );
        if (!$result['success']) {
            setFlash('error', $result['error']);
        } else {
            setFlash(
                'success',
                'Đã gia hạn đến ' . substr($result['end_time'], 0, 5)
                    . '. Chi phí gia hạn ' . formatMoney($result['amount'])
                    . ' đã được ghi vào hóa đơn.'
            );
        }
        redirect('admin/pitches/operating');
    }

    public function transferAndExtendOperatingBooking($id)
    {
        if (!$this->user->canConfirm()) {
            setFlash('error', 'Bạn không có quyền chuyển hoặc gia hạn sân.');
            redirect('admin/pitches/operating');
            return;
        }
        if ($_SERVER['REQUEST_METHOD'] !== 'POST'
            || !isValidCsrfToken($_POST['_csrf_token'] ?? null)) {
            setFlash('error', 'Phiên yêu cầu không hợp lệ hoặc đã hết hạn.');
            redirect('admin/pitches/operating');
            return;
        }

        $pitchId = (int)($_POST['pitch_id'] ?? 0);
        $courtNumber = (int)($_POST['court_number'] ?? 0);
        $minutes = (int)($_POST['minutes'] ?? 60);
        $result = $this->booking->transferAndExtendActiveBooking(
            (int)$id,
            $pitchId,
            $courtNumber,
            (int)$this->currentUserId(),
            $minutes
        );
        if (!$result['success']) {
            setFlash('error', $result['error']);
        } else {
            setFlash(
                'success',
                'Đã chuyển khách sang ' . $result['pitch_name']
                    . ' - Sân ' . $result['court_number']
                    . ' và gia hạn đến ' . substr($result['end_time'], 0, 5)
                    . '. Chi phí gia hạn ' . formatMoney($result['amount'])
                    . ' đã được ghi vào hóa đơn.'
            );
        }
        redirect('admin/pitches/operating');
    }

    public function serviceSaleInvoice($id)
    {
        $sale = $this->serviceSale->findForInvoice((int)$id);
        if (!$sale) {
            redirect404();
            return;
        }

        return view('admin.bookings.service_sale_invoice', [
            'sale' => $sale,
            'currentUser' => $this->currentUser(),
        ]);
    }

    public function handleServiceRequest($id, $decision)
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST'
            || !isValidCsrfToken($_POST['_csrf_token'] ?? null)) {
            setFlash('error', 'Phiên yêu cầu không hợp lệ hoặc đã hết hạn.');
            redirect('admin/service-requests');
            return;
        }
        if (!in_array($decision, ['accept', 'reject'], true)) {
            setFlash('error', 'Thao tác xử lý không hợp lệ.');
            redirect('admin/service-requests');
            return;
        }

        $admin = $this->currentUser();
        $status = $decision === 'accept' ? 'accepted' : 'rejected';
        $result = $this->serviceRequest->updateStatus(
            (int)$id,
            (int)$admin['id'],
            $status,
            trim((string)($_POST['staff_note'] ?? ''))
        );
        if (!$result['success']) {
            setFlash('error', $result['error']);
            redirect('admin/service-requests');
            return;
        }

        try {
            $this->notification->createForUser(
                (int)$result['requested_by'],
                'service_request',
                $status === 'accepted' ? 'Yêu cầu dịch vụ đã được xác nhận' : 'Yêu cầu dịch vụ bị từ chối',
                ($status === 'accepted' ? 'Nhân viên đã xác nhận' : 'Nhân viên đã từ chối')
                    . ' yêu cầu dịch vụ cho đơn #' . (int)$result['booking_id'] . '.',
                route('my-bookings'),
                'service-request:' . (int)$id . ':' . $status
            );
        } catch (\Throwable $e) {
            error_log('Unable to notify customer about service request #' . (int)$id . ': ' . $e->getMessage());
        }

        setFlash('success', $status === 'accepted'
            ? 'Đã xác nhận yêu cầu dịch vụ; tổng tiền và tồn kho đã được cập nhật.'
            : 'Đã từ chối yêu cầu dịch vụ.');
        redirect('admin/service-requests');
    }

    public function approveCancellationRequest($id)
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST'
            || !isValidCsrfToken($_POST['_csrf_token'] ?? null)) {
            setFlash('error', 'Phiên yêu cầu không hợp lệ hoặc đã hết hạn.');
            redirect('admin/cancellation-requests');
            return;
        }

        $request = $this->cancellationRequest->find((int)$id);
        if (!$request || $request['status'] !== 'pending') {
            setFlash('error', 'Yêu cầu không tồn tại hoặc đã được xử lý.');
            redirect('admin/cancellation-requests');
            return;
        }

        $admin = $this->currentUser();
        $reviewRequestId = date('YmdHis') . bin2hex(random_bytes(4));
        $request = $this->cancellationRequest->claimForReview(
            (int)$id,
            (int)$admin['id'],
            $reviewRequestId
        );
        if (!$request) {
            setFlash('error', 'Yêu cầu đang được xử lý ở phiên khác.');
            redirect('admin/cancellation-requests');
            return;
        }

        if ((float)$request['refund_amount'] <= 0
            && $request['payment_method'] === 'vnpay'
            && $request['payment_status'] === Booking::PAY_UNPAID
            && !empty($request['vnpay_txn_ref'])) {
            $message = 'VNPay chưa xác nhận giao dịch. Đối soát trạng thái giao dịch trước khi hủy để tránh bỏ sót tiền khách vừa thanh toán.';
            $this->cancellationRequest->setStatus((int)$id, 'manual_review', null, $message);
            $this->notifyCancellationStatus(
                $request,
                'manual_review',
                'Yêu cầu hủy cần được kiểm tra',
                $message
            );
            setFlash('error', $message);
            redirect('admin/cancellation-requests');
            return;
        }

        $cancelResult = $this->booking->cancel(
            (int)$request['booking_id'],
            'Khách yêu cầu hủy: ' . $request['request_reason']
        );
        if (!$cancelResult['success']) {
            $message = $cancelResult['error'] ?? 'Không thể hủy đơn đặt sân.';
            $this->cancellationRequest->setStatus((int)$id, 'manual_review', null, $message);
            $this->notifyCancellationStatus(
                $request,
                'manual_review',
                'Yêu cầu hủy cần được kiểm tra',
                $message
            );
            setFlash('error', $message);
            redirect('admin/cancellation-requests');
            return;
        }

        $message = 'Đơn đã được hủy';
        $this->sendBookingStatusEmail(
            (int)$request['booking_id'],
            Booking::STATUS_CANCELLED,
            'Khách yêu cầu hủy: ' . $request['request_reason']
        );
        $this->cancellationRequest->setStatus((int)$id, 'approved', null, $message);
        $this->notifyCancellationStatus(
            $request,
            'completed',
            'Đơn đã được hủy',
            $message . ' Mã đơn #' . (int)$request['booking_id'] . '.'
        );
        setFlash('success', $message);
        redirect('admin/cancellation-requests');
    }

    public function rejectCancellationRequest($id)
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST'
            || !isValidCsrfToken($_POST['_csrf_token'] ?? null)) {
            setFlash('error', 'Phiên yêu cầu không hợp lệ hoặc đã hết hạn.');
            redirect('admin/cancellation-requests');
            return;
        }

        $reason = trim((string)($_POST['review_message'] ?? ''));
        if ($reason === '' || mb_strlen($reason) > 500) {
            setFlash('error', 'Vui lòng nhập lý do từ chối (tối đa 500 ký tự).');
            redirect('admin/cancellation-requests');
            return;
        }
        if (!$this->cancellationRequest->reject((int)$id, (int)$this->currentUserId(), $reason)) {
            setFlash('error', 'Yêu cầu không tồn tại hoặc đã được xử lý.');
            redirect('admin/cancellation-requests');
            return;
        }
        $request = $this->cancellationRequest->find((int)$id);
        if ($request) {
            $this->notifyCancellationStatus(
                $request,
                'rejected',
                'Yêu cầu hủy bị từ chối',
                'Yêu cầu hủy đơn #' . (int)$request['booking_id'] . ' bị từ chối: ' . $reason
            );
        }
        setFlash('success', 'Đã từ chối yêu cầu hủy.');
        redirect('admin/cancellation-requests');
    }

    private function notifyCancellationStatus(array $request, string $event, string $title, string $message): void
    {
        $this->notification->createForUser(
            (int)$request['customer_user_id'],
            'cancellation',
            $title,
            $message,
            route('my-bookings'),
            'cancellation:request:' . (int)$request['id'] . ':' . $event
        );
    }

    /**
     * Gửi email xác nhận đã nhận đủ tiền cọc (cho khách + quản trị).
     * Mọi lỗi chỉ ghi log, không làm gián đoạn thao tác quản trị.
     */
    private function sendDepositConfirmationEmail(int $bookingId): void
    {
        try {
            (new BookingNotifier())->notifyPaid($bookingId);
        } catch (\Throwable $e) {
            error_log(
                'Admin BookingController: không gửi được email xác nhận cọc cho đơn #' . $bookingId
                . ': ' . $e->getMessage()
            );
        }
    }

    private function sendBookingStatusEmail(int $bookingId, string $status, ?string $reason = null): void
    {
        try {
            (new BookingNotifier())->notifyStatusChanged($bookingId, $status, $reason);
        } catch (\Throwable $e) {
            error_log(
                'Admin BookingController: không gửi được email cập nhật trạng thái cho đơn #' . $bookingId
                . ': ' . $e->getMessage()
            );
        }
    }

    private function sendBookingCreatedEmail(int $bookingId): void
    {
        try {
            (new BookingNotifier())->notifyCreated($bookingId);
        } catch (\Throwable $e) {
            error_log(
                'Admin BookingController: không gửi được email thông báo tạo đơn #' . $bookingId
                . ': ' . $e->getMessage()
            );
        }
    }

    /* ============================================================
     *  DASHBOARD - THỐNG KÊ TỔNG QUAN
     * ============================================================ */
    public function dashboard()
    {
        $today    = date('Y-m-d');
        $timeNow  = date('H:i:s');

        $totalToday     = $this->booking->countToday();
        $countPending   = $this->booking->countPending($today);
        $countInProg    = $this->booking->countInProgress($today);
        $countCompleted = $this->booking->countCompleted($today);
        $countCancelled = $this->booking->countCancelled($today);
        $countFreeNow   = $this->booking->countPitchesCurrentlyFree($today, $timeNow, $this->pitch);

        $revenueToday   = $this->booking->todayRevenue();
        $totalRevenue   = $this->booking->revenue();
        $period = $_GET['period'] ?? 'day';
        if (!in_array($period, ['day', 'week', 'month', 'range'], true)) {
            $period = 'day';
        }
        $periodDays = 2;

        if ($period === 'range') {
            $requestedDate = $_GET['date'] ?? '';
            $rangeStart = is_string($requestedDate)
                ? \DateTimeImmutable::createFromFormat('!Y-m-d', $requestedDate)
                : false;
            $dateErrors = \DateTimeImmutable::getLastErrors();
            if (
                !$rangeStart
                || ($dateErrors !== false && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0))
                || $rangeStart->format('Y-m-d') !== $requestedDate
            ) {
                $rangeStart = new \DateTimeImmutable($today);
            }

            $requestedDays = filter_var($_GET['days'] ?? null, FILTER_VALIDATE_INT, [
                'options' => ['min_range' => 2, 'max_range' => 31],
            ]);
            $periodDays = $requestedDays === false ? 2 : $requestedDays;
            $periodFrom = $rangeStart->format('Y-m-d');
            $periodTo = $rangeStart->modify('+' . ($periodDays - 1) . ' days')->format('Y-m-d');
            $periodLabel = $periodDays . ' ngày liên tiếp';
        } elseif ($period === 'week') {
            $anchorDate = !empty($_GET['date']) && strtotime($_GET['date']) !== false
                ? date('Y-m-d', strtotime($_GET['date']))
                : $today;
            $periodFrom = date('Y-m-d', strtotime('monday this week', strtotime($anchorDate)));
            $periodTo = date('Y-m-d', strtotime('sunday this week', strtotime($anchorDate)));
            $periodLabel = 'Tuần này';
        } elseif ($period === 'month') {
            $monthValue = preg_match('/^\d{4}-\d{2}$/', (string)($_GET['month'] ?? ''))
                ? $_GET['month']
                : date('Y-m');
            $periodFrom = $monthValue . '-01';
            $periodTo = date('Y-m-t', strtotime($periodFrom));
            $periodLabel = 'Tháng này';
        } else {
            $periodFrom = !empty($_GET['date']) && strtotime($_GET['date']) !== false
                ? date('Y-m-d', strtotime($_GET['date']))
                : $today;
            $periodTo = $periodFrom;
            $periodLabel = 'Hôm nay';
        }

        $periodRevenue = $this->booking->revenue($periodFrom, $periodTo);
        $revenueSeriesRows = $this->booking->revenueSeries($periodFrom, $periodTo);
        $revenueChartLabels = [];
        $revenueChartValues = [];
        $cursor = strtotime($periodFrom);
        $endCursor = strtotime($periodTo);
        while ($cursor <= $endCursor) {
            $dateKey = date('Y-m-d', $cursor);
            $revenueChartLabels[] = date('d/m', $cursor);
            $revenueChartValues[] = $revenueSeriesRows[$dateKey]['total_revenue'] ?? 0;
            $cursor = strtotime('+1 day', $cursor);
        }
        $mostBookedPitches = $this->booking->mostBookedPitches(10, $periodFrom, $periodTo);
        $mostBookedHours  = $this->booking->mostBookedHours(24, $periodFrom, $periodTo);
        $totalActive    = $this->pitch->count();

        $recentBookings = $this->booking->all(['booking_date' => $today]);
        if (count($recentBookings) === 0) {
            $recentBookings = $this->booking->all();
            $recentBookings = array_slice($recentBookings, 0, 10);
        }

        $pitches = $this->pitch->all('active');

        $success = getFlash('success');
        $error   = getFlash('error');

        return view('admin.dashboard', [
            'totalToday'      => $totalToday,
            'countPending'    => $countPending,
            'countInProgress' => $countInProg,
            'countCompleted'  => $countCompleted,
            'countCancelled'  => $countCancelled,
            'countFreeNow'    => $countFreeNow,
            'revenueToday'    => $revenueToday,
            'totalRevenue'    => $revenueToday['total_revenue'],
            'totalBooked'     => $revenueToday['total_booked'],
            'allTimeRevenue'  => $totalRevenue,
            'period'          => $period,
            'periodDays'      => $periodDays,
            'periodLabel'     => $periodLabel,
            'periodFrom'      => $periodFrom,
            'periodTo'        => $periodTo,
            'periodRevenue'   => $periodRevenue,
            'revenueChartLabels' => $revenueChartLabels,
            'revenueChartValues' => $revenueChartValues,
            'mostBookedPitches' => $mostBookedPitches,
            'mostBookedHours'  => $mostBookedHours,
            'totalActive'     => $totalActive,
            'recentBookings'  => $recentBookings,
            'pitches'         => $pitches,
            'today'           => $today,
            'success'         => $success,
            'error'           => $error,
            'currentUser'     => $this->currentUser(),
        ]);
    }

    /* ============================================================
     *  INDEX - DANH SÁCH LỊCH ĐẶT (VỚI BỘ LỌC VÀ TÌM KIẾM)
     * ============================================================ */
    public function index()
    {
        if (!$this->user->canAccessAdmin()) {
            setFlash('error', 'Bạn không có quyền xem danh sách đặt sân');
            redirect('admin/dashboard');
            return;
        }

        $filters = [
            'q'              => trim($_GET['q']               ?? ''),
            'status'         => trim($_GET['status']          ?? ''),
            'payment_status' => trim($_GET['payment_status']  ?? ''),
            'pitch_id'       => trim($_GET['pitch_id']        ?? ''),
            'booking_date'   => trim($_GET['booking_date']    ?? ''),
            'from_date'      => trim($_GET['from_date']       ?? ''),
            'to_date'        => trim($_GET['to_date']         ?? ''),
        ];

        $bookings = $this->booking->all($filters);
        $pitches  = $this->pitch->all();
        $statuses      = Booking::getBookingStatuses();
        $payStatuses   = Booking::getPaymentStatuses();
        $payMethods    = Booking::getPaymentMethods();

        // Gộp các booking thuộc cùng một gói đặt cố định (series_id) thành 1 dòng đơn.
        $grouped = [];
        $seriesIds = [];
        foreach ($bookings as $b) {
            $sid = !empty($b['series_id']) ? (int)$b['series_id'] : 0;
            if ($sid > 0) {
                $seriesIds[] = $sid;
                $key = 's_' . $sid;
            } else {
                $key = 'b_' . (int)$b['id'];
            }
            if (!isset($grouped[$key])) {
                $b['is_series'] = $sid > 0;
                $grouped[$key] = $b;
            } else {
                // Giữ booking có booking_date nhỏ nhất làm đại diện cho gói.
                if (strcmp($b['booking_date'], $grouped[$key]['booking_date']) < 0) {
                    $grouped[$key] = $b;
                    $grouped[$key]['is_series'] = true;
                }
            }
        }
        $seriesSummary = $this->booking->getSeriesSummary($seriesIds);
        foreach ($grouped as $key => $b) {
            if (!empty($b['series_id']) && isset($seriesSummary[(int)$b['series_id']])) {
                $sum = $seriesSummary[(int)$b['series_id']];
                $grouped[$key]['series_count']    = $sum['count'];
                $grouped[$key]['series_min_date'] = $sum['min_date'];
                $grouped[$key]['series_max_date'] = $sum['max_date'];
                $grouped[$key]['total_price']     = $sum['total_price'];
                $grouped[$key]['paid_amount']     = $sum['paid_amount'];
                $grouped[$key]['recurrence_type'] = $sum['recurrence_type'];
                $grouped[$key]['recurrence_weekdays'] = $sum['recurrence_weekdays'];
                $grouped[$key]['weekday_time_slots'] = $sum['weekday_time_slots'];
            } else {
                $grouped[$key]['series_count'] = 0;
            }
        }
        $bookings = array_values($grouped);
        $statusOrder = [
            Booking::STATUS_PENDING => 0,
            Booking::STATUS_CONFIRMED => 1,
            Booking::STATUS_IN_PROGRESS => 2,
            Booking::STATUS_COMPLETED => 3,
            Booking::STATUS_CANCELLED => 4,
        ];
        usort($bookings, static function (array $left, array $right) use ($statusOrder): int {
            $statusComparison = ($statusOrder[$left['status']] ?? PHP_INT_MAX)
                <=> ($statusOrder[$right['status']] ?? PHP_INT_MAX);
            if ($statusComparison !== 0) {
                return $statusComparison;
            }

            $createdAtComparison = strcmp(
                (string)($right['created_at'] ?? ''),
                (string)($left['created_at'] ?? '')
            );
            if ($createdAtComparison !== 0) {
                return $createdAtComparison;
            }

            return (int)$right['id'] <=> (int)$left['id'];
        });

        $success = getFlash('success');
        $error   = getFlash('error');

        return view('admin.bookings.index', [
            'bookings'    => $bookings,
            'pitches'     => $pitches,
            'filters'     => $filters,
            'statuses'    => $statuses,
            'payStatuses' => $payStatuses,
            'payMethods'  => $payMethods,
            'success'     => $success,
            'error'       => $error,
            'currentUser' => $this->currentUser(),
            'canDelete'   => $this->user->canDelete(),
            'canEdit'     => $this->user->canEdit(),
            'canCreate'   => $this->user->canCreate(),
            'canCancel'   => $this->user->canCancel(),
            'canConfirm'  => $this->user->canConfirm(),
            'canPay'      => $this->user->canUpdatePayment(),
        ]);
    }

    public function checkInDesk()
    {
        if (!$this->user->canAccessAdmin()) {
            setFlash('error', 'Bạn không có quyền sử dụng chức năng check-in.');
            redirect('admin/dashboard');
            return;
        }

        $date = trim((string)($_GET['date'] ?? date('Y-m-d')));
        $dateParts = explode('-', $date);
        $validDate = count($dateParts) === 3
            && ctype_digit(implode('', $dateParts))
            && checkdate((int)$dateParts[1], (int)$dateParts[2], (int)$dateParts[0])
            && $date === sprintf('%04d-%02d-%02d', (int)$dateParts[0], (int)$dateParts[1], (int)$dateParts[2]);
        if (!$validDate) {
            $date = date('Y-m-d');
            setFlash('error', 'Ngày tra cứu không hợp lệ. Đang hiển thị hôm nay.');
        }

        $query = trim((string)($_GET['q'] ?? ''));
        $filters = ['booking_date' => $date, 'q' => $query];
        $confirmedBookings = $this->booking->all($filters + ['status' => Booking::STATUS_CONFIRMED]);
        $checkedInBookings = $this->booking->all($filters + ['status' => Booking::STATUS_IN_PROGRESS]);

        return view('admin.bookings.checkin', [
            'date' => $date,
            'query' => $query,
            'confirmedBookings' => $confirmedBookings,
            'checkedInBookings' => $checkedInBookings,
            'canConfirm' => $this->user->canConfirm(),
            'success' => getFlash('success'),
            'error' => getFlash('error'),
            'currentUser' => $this->currentUser(),
        ]);
    }

    public function checkIn($id)
    {
        if (!$this->user->canConfirm()) {
            setFlash('error', 'Bạn không có quyền check-in đơn đặt sân.');
            redirect('admin/check-in');
            return;
        }
        if ($_SERVER['REQUEST_METHOD'] !== 'POST'
            || !isValidCsrfToken($_POST['_csrf_token'] ?? null)) {
            setFlash('error', 'Phiên yêu cầu không hợp lệ hoặc đã hết hạn.');
            redirect('admin/check-in');
            return;
        }

        $booking = $this->booking->findCheckInDetails((int)$id);
        if (!$booking) {
            setFlash('error', 'Không tìm thấy đơn đặt sân.');
            redirect('admin/check-in');
            return;
        }
        $this->processCheckIn($booking, (int)$this->currentUserId());
        redirect('admin/check-in?date=' . urlencode(date('Y-m-d')));
    }

    public function checkInDetails($id)
    {
        if (!$this->user->canConfirm()) {
            setFlash('error', 'Bạn không có quyền xem thông tin check-in.');
            redirect('admin/check-in');
            return;
        }

        $booking = $this->booking->findCheckInDetails((int)$id);
        if (!$booking) {
            setFlash('error', 'Không tìm thấy đơn đặt sân.');
            redirect('admin/check-in');
            return;
        }

        return $this->renderCheckInDetails($booking);
    }

    public function checkInQr()
    {
        if (!$this->user->canConfirm()) {
            setFlash('error', 'Bạn không có quyền check-in đơn đặt sân.');
            redirect('admin/check-in');
            return;
        }
        if ($_SERVER['REQUEST_METHOD'] !== 'POST'
            || !isValidCsrfToken($_POST['_csrf_token'] ?? null)) {
            setFlash('error', 'Phiên yêu cầu không hợp lệ hoặc đã hết hạn.');
            redirect('admin/check-in');
            return;
        }

        $token = $_POST['checkin_token'] ?? '';
        if (!is_string($token)) {
            setFlash('error', 'Mã QR không đúng hoặc không hợp lệ. Vui lòng quét lại mã trên đơn đặt sân.');
            redirect('admin/check-in');
            return;
        }

        $token = trim($token);
        if (preg_match('/^BALL247-CHECKIN:([a-f0-9]{64})$/i', $token, $matches)) {
            $token = $matches[1];
        }
        $token = strtolower($token);
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            setFlash('error', 'Mã QR không đúng hoặc không hợp lệ. Vui lòng quét lại mã trên đơn đặt sân.');
            redirect('admin/check-in');
            return;
        }

        $booking = $this->booking->findByCheckInToken($token);
        if (!$booking) {
            setFlash('error', 'QR này không thuộc đơn đặt sân hợp lệ của Ball247 hoặc mã đã bị thay đổi. Vui lòng yêu cầu khách mở lại mã QR mới nhất.');
            redirect('admin/check-in');
            return;
        }

        $details = $this->booking->findCheckInDetails((int)$booking['id']);
        if (!$details) {
            setFlash('error', 'Không thể tải thông tin đơn đặt sân.');
            redirect('admin/check-in');
            return;
        }

        return $this->renderCheckInDetails($details);
    }

    public function confirmCheckIn($id)
    {
        if (!$this->user->canConfirm()) {
            setFlash('error', 'Bạn không có quyền check-in đơn đặt sân.');
            redirect('admin/check-in');
            return;
        }
        if ($_SERVER['REQUEST_METHOD'] !== 'POST'
            || !isValidCsrfToken($_POST['_csrf_token'] ?? null)) {
            setFlash('error', 'Phiên yêu cầu không hợp lệ hoặc đã hết hạn.');
            redirect('admin/check-in');
            return;
        }

        $note = is_string($_POST['checkin_note'] ?? null) ? trim($_POST['checkin_note']) : '';
        if (mb_strlen($note) > 500) {
            setFlash('error', 'Ghi chú check-in không được vượt quá 500 ký tự.');
            redirect('admin/check-in/' . (int)$id);
            return;
        }

        $booking = $this->booking->findCheckInDetails((int)$id);
        if (!$booking) {
            setFlash('error', 'Không tìm thấy đơn đặt sân.');
            redirect('admin/check-in');
            return;
        }

        $this->processCheckIn($booking, (int)$this->currentUserId(), $note);
        redirect('admin/check-in/' . (int)$id);
    }

    private function renderCheckInDetails(array $booking)
    {
        $canCheckIn = $booking['booking_date'] === date('Y-m-d')
            && $booking['status'] === Booking::STATUS_CONFIRMED
            && in_array($booking['payment_status'], [
                Booking::PAY_DEPOSIT,
                Booking::PAY_PARTIAL,
                Booking::PAY_PAID,
            ], true)
            && $this->isWithinCheckInWindow($booking);
        $seriesDateRange = !empty($booking['series_id'])
            ? $this->booking->getSeriesDateRange((int)$booking['series_id'])
            : null;
        $seriesSummary = null;
        if (!empty($booking['series_id'])) {
            $seriesMap = $this->booking->getSeriesSummary([(int)$booking['series_id']]);
            $seriesSummary = $seriesMap[(int)$booking['series_id']] ?? null;
        }
        return view('admin.bookings.checkin_details', [
            'booking' => $booking,
            'seriesDateRange' => $seriesDateRange,
            'seriesSummary' => $seriesSummary,
            'canCheckIn' => $canCheckIn,
            'checkInWindowMessage' => $this->getCheckInWindowMessage($booking),
            'success' => getFlash('success'),
            'error' => getFlash('error'),
            'currentUser' => $this->currentUser(),
        ]);
    }

    private function isWithinCheckInWindow(array $booking): bool
    {
        if ($booking['booking_date'] !== date('Y-m-d')) {
            return false;
        }

        $now = strtotime(date('Y-m-d H:i:s'));
        $start = strtotime($booking['booking_date'] . ' ' . $booking['start_time']);
        $end = strtotime($booking['booking_date'] . ' ' . $booking['end_time']);
        if ($end <= $start) {
            $end = strtotime('+1 day', $end);
        }

        return $now >= ($start - 20 * 60) && $now <= $end;
    }

    private function getCheckInWindowMessage(array $booking): string
    {
        $today = date('Y-m-d');
        if ($booking['booking_date'] > $today) {
            $start = strtotime($booking['booking_date'] . ' ' . $booking['start_time']);
            $bookingDayStart = strtotime($booking['booking_date'] . ' 00:00:00');
            $openAt = max($bookingDayStart, $start - 20 * 60);
            return 'Đơn đặt sân ngày ' . date('d/m/Y', strtotime($booking['booking_date']))
                . '. Chỉ được check-in từ ' . date('H:i d/m/Y', $openAt)
                . ' (20 phút trước giờ bắt đầu).';
        }
        if ($booking['booking_date'] < $today) {
            return 'Đơn đặt sân ngày ' . date('d/m/Y', strtotime($booking['booking_date']))
                . ' đã qua; không thể check-in.';
        }

        $now = time();
        $start = strtotime($booking['booking_date'] . ' ' . $booking['start_time']);
        $end = strtotime($booking['booking_date'] . ' ' . $booking['end_time']);
        if ($end <= $start) {
            $end = strtotime('+1 day', $end);
        }

        if ($now < ($start - 20 * 60)) {
            $openAt = date('H:i', $start - 20 * 60);
            return 'Chưa đến thời gian check-in. Chỉ được check-in từ ' . $openAt . ' (20 phút trước giờ bắt đầu).';
        }
        if ($now > $end) {
            return 'Đã quá thời gian check-in của khung giờ này.';
        }
        return 'Đang trong thời gian cho phép check-in.';
    }

    private function processCheckIn(array $booking, int $staffId, string $note = ''): void
    {
        $bookingId = (int)$booking['id'];
        if ($booking['booking_date'] !== date('Y-m-d')) {
            setFlash('error', $this->getCheckInWindowMessage($booking));
            return;
        }
        if ($booking['status'] !== Booking::STATUS_CONFIRMED) {
            setFlash(
                $booking['status'] === Booking::STATUS_IN_PROGRESS ? 'success' : 'error',
                $booking['status'] === Booking::STATUS_IN_PROGRESS
                    ? 'Đơn này đã được check-in trước đó.'
                    : 'Chỉ đơn đã xác nhận mới được check-in.'
            );
            return;
        }
        if (!$this->isWithinCheckInWindow($booking)) {
            setFlash('error', $this->getCheckInWindowMessage($booking));
            return;
        }

        if ($this->booking->checkInToday($bookingId, $staffId, $note) === 1) {
            setFlash('success', 'Check-in thành công cho đơn ' . bookingCode($bookingId) . '.');
            return;
        }

        $latestBooking = $this->booking->find($bookingId);
        if ($latestBooking && $latestBooking['status'] === Booking::STATUS_IN_PROGRESS) {
            setFlash('success', 'Đơn này đã được check-in trước đó.');
        } else {
            setFlash('error', 'Đơn đã thay đổi trạng thái hoặc không còn thuộc ngày hôm nay; vui lòng kiểm tra lại.');
        }
    }

    /* ============================================================
     *  CALENDAR - XEM LỊCH DẠNG BẢNG (SÂN x GIỜ)
     * ============================================================ */
    public function calendar()
    {
        if (!$this->user->canAccessAdmin()) {
            setFlash('error', 'Bạn không có quyền xem lịch sân');
            redirect('admin/dashboard');
            return;
        }

        $date      = $_GET['date']      ?? date('Y-m-d');
        $pitchId   = $_GET['pitch_id']  ?? '';

        $today     = date('Y-m-d');
        if ($date < $today && empty($_GET['date'])) $date = $today;

        $pitches = [];
        $pitchMerge = new PitchMerge();
        foreach ($this->pitch->all('active') as $pitch) {
            if (!empty($pitch['is_merged'])) {
                $merge = $pitchMerge->findActiveByPitchAndDate((int)$pitch['id'], $date);
                if (!$merge) {
                    continue;
                }
                $pitch['opening_time'] = $merge['start_time'];
                $pitch['closing_time'] = $merge['end_time'];
            }
            $pitches[] = $pitch;
        }
        $slots     = $this->timeSlot->all();

        $pitchMap  = [];
        foreach ($pitches as $p) {
            if ($pitchId && (int)$pitchId !== (int)$p['id']) continue;
            $fieldCount = max(1, (int)($p['field_count'] ?? 1));
            for ($courtNumber = 1; $courtNumber <= $fieldCount; $courtNumber++) {
                $courtPitch = $p;
                $courtPitch['court_number'] = $courtNumber;
                $pitchMap[(int)$p['id'] . '-' . $courtNumber] = [
                    'pitch'   => $courtPitch,
                    'booking' => $this->booking->getByPitchAndDate((int)$p['id'], $date, false, $courtNumber),
                    'locks'   => $this->pitchLock->getByPitchAndDate((int)$p['id'], $date, $courtNumber),
                ];
            }
        }

        // Mỗi slot sẽ map với booking nào đó overlap nó
        function findBookingAtSlot($slotStart, $slotEnd, $bookings) {
            foreach ($bookings as $b) {
                if ($slotStart < $b['end_time'] && $slotEnd > $b['start_time']) {
                    return $b;
                }
            }
            return null;
        }

        $success = getFlash('success');
        $error   = getFlash('error');

        return view('admin.bookings.calendar', [
            'date'        => $date,
            'pitches'     => $pitches,
            'pitchId'     => $pitchId,
            'slots'       => $slots,
            'pitchMap'    => $pitchMap,
            'findFn'      => null,
            'success'     => $success,
            'error'       => $error,
            'canCreate'   => $this->user->canCreate(),
            'canLock'     => $this->user->canCreate(),
            'currentUser' => $this->currentUser(),
        ]);
    }

    /* ============================================================
     *  THÊM LỊCH ĐẶT (create / store)
     * ============================================================ */
    public function create()
    {
        if (!$this->user->canCreate()) {
            setFlash('error', 'Bạn không có quyền thêm lịch đặt sân');
            redirect('admin/bookings');
            return;
        }

        $old   = $_SESSION['old'] ?? [];
        $error = getFlash('error');

        return view('admin.bookings.create', [
            'pitches'      => $this->pitch->all('active'),
            'timeSlots'    => $this->timeSlot->all(),
            'bookingStatuses' => Booking::getBookingStatuses(),
            'paymentStatuses' => Booking::getPaymentStatuses(),
            'paymentMethods'  => Booking::getPaymentMethods(),
            'old'          => $old,
            'error'        => $error,
            'currentUser'  => $this->currentUser(),
        ]);
    }

    public function store()
    {
        if (!$this->user->canCreate()) {
            setFlash('error', 'Bạn không có quyền thêm lịch đặt sân');
            redirect('admin/bookings');
            return;
        }

        $data = $_POST;
        keepOld($data);

        $errors = $this->validateBookingForm($data, 'create');
        if (!empty($errors)) {
            setFlash('error', reset($errors));
            redirect('admin/bookings/create');
            return;
        }

        $customer = $this->customer->findOrCreate(
            trim($data['customer_name']),
            trim($data['customer_phone']),
            $data['customer_email'] ?? ''
        );
        if (!$customer) {
            setFlash('error', 'Không thể tạo/lấy thông tin khách hàng');
            redirect('admin/bookings/create');
            return;
        }

        $startTime = $this->normalizeTime($data['start_time']);
        $endTime   = $this->normalizeTime($data['end_time']);

        $hours = Booking::calcHoursDiff($startTime, $endTime);
        $pitch = $this->pitch->find((int)$data['pitch_id']);
        $pricePerHour = (float)($pitch['price_per_hour'] ?? 0);

        $total = (float)($data['total_price'] ?? 0);
        if ($total <= 0) $total = (float)$pricePerHour * max(1, $hours);

        $deposit = (float)($data['deposit'] ?? 0);
        $paid    = (float)($data['paid_amount'] ?? 0);

        $createData = [
            'customer_id'    => (int)$customer['id'],
            'pitch_id'       => (int)$data['pitch_id'],
            'court_number'   => (int)($data['court_number'] ?? 1),
            'booking_date'   => $data['booking_date'],
            'start_time'     => $startTime,
            'end_time'       => $endTime,
            'total_price'    => $total,
            'deposit'        => $deposit,
            'paid_amount'    => $paid,
            'payment_method' => $data['payment_method'] ?? 'cash',
            'status'         => $data['status'] ?? Booking::STATUS_PENDING,
            'note'           => $data['note'] ?? '',
            'created_by'     => $this->currentUserId(),
        ];

        $result = $this->booking->create($createData);
        if (!$result['success']) {
            setFlash('error', $result['error']);
            redirect('admin/bookings/create');
            return;
        }

        $this->sendBookingCreatedEmail((int)$result['id']);

        // Nếu quản trị tạo đơn đã ghi nhận đủ tiền cọc thì gửi email xác nhận thanh toán.
        if ($deposit > 0 && $paid >= $deposit) {
            $this->sendDepositConfirmationEmail((int)$result['id']);
        }

        unset($_SESSION['old']);
        setFlash('success', 'Thêm lịch đặt sân thành công! Mã đơn #' . $result['id']);
        redirect('admin/bookings/' . $result['id']);
    }

    /* ============================================================
     *  XEM CHI TIẾT LỊCH ĐẶT
     * ============================================================ */
    public function show($id)
    {
        $booking = $this->booking->find((int)$id);
        if (!$booking) { redirect404(); return; }

        $customer = $this->customer->find((int)$booking['customer_id']);
        $history  = $customer ? $this->customer->bookings((int)$customer['id']) : [];

        $success = getFlash('success');
        $error   = getFlash('error');

        // Nếu booking thuộc gói đặt tháng, lấy tổng hợp cả gói để hiển thị & thanh toán.
        $seriesSummary = null;
        $series = null;
        $seriesWeekdayLabels = [];
        $seriesWeekdayTimeSlots = [];
        if (!empty($booking['series_id'])) {
            $seriesMap = $this->booking->getSeriesSummary([(int)$booking['series_id']]);
            $seriesSummary = $seriesMap[(int)$booking['series_id']] ?? null;
            $series = $this->booking->findSeries((int)$booking['series_id']);
            $seriesWeekdayLabels = $series
                ? Booking::formatWeekdayList($series['recurrence_weekdays'] ?? null)
                : [];
            $seriesWeekdayTimeSlots = $seriesSummary['weekday_time_slots'] ?? [];
        }

        $remaining = $seriesSummary
            ? max(0, $seriesSummary['total_price'] - $seriesSummary['paid_amount'])
            : Booking::calcRemaining($booking['total_price'], $booking['paid_amount']);

        $bookingServices = $this->bookingService->allByBooking((int)$booking['id']);
        $bookingExtensions = $this->booking->getExtensionsForBooking((int)$booking['id']);
        $bookingExtensionTotal = array_sum(array_map(
            static fn ($item) => (float)$item['amount'],
            $bookingExtensions
        ));
        $bookingServicesTotal = array_sum(array_map(
            static fn ($item) => (float)$item['subtotal'],
            $bookingServices
        ));

        return view('admin.bookings.show', [
            'booking'         => $booking,
            'bookingServices' => $bookingServices,
            'bookingExtensions' => $bookingExtensions,
            'bookingExtensionTotal' => $bookingExtensionTotal,
            'pitchTotal' => max(0, (float)$booking['total_price'] - $bookingServicesTotal - $bookingExtensionTotal),
            'paymentTransactions' => $this->booking->getPaymentTransactions((int)$booking['id']),
            'customer'        => $customer,
            'history'         => array_filter($history, fn($h) => (int)$h['id'] !== (int)$booking['id']),
            'statuses'        => Booking::getBookingStatuses(),
            'payStatuses'     => Booking::getPaymentStatuses(),
            'payMethods'      => Booking::getPaymentMethods(),
            'success'         => $success,
            'error'           => $error,
            'currentUser'     => $this->currentUser(),
            'canEdit'         => $this->user->canEdit(),
            'canCancel'       => $this->user->canCancel(),
            'canDelete'       => $this->user->canDelete(),
            'canConfirm'      => $this->user->canConfirm(),
            'canPay'          => $this->user->canUpdatePayment(),
            'availableServices' => $this->service->getAvailableForBooking(),
            'remaining'       => $remaining,
            'hours'           => Booking::calcHoursDiff($booking['start_time'], $booking['end_time']),
            'seriesSummary'   => $seriesSummary,
            'series'          => $series,
            'seriesWeekdayLabels' => $seriesWeekdayLabels,
            'seriesWeekdayTimeSlots' => $seriesWeekdayTimeSlots,
        ]);
    }

    public function invoice($id)
    {
        $booking = $this->booking->find((int)$id);
        if (!$booking) {
            redirect404();
            return;
        }

        $transactions = $this->booking->getPaymentTransactions((int)$booking['id']);
        $received = 0.0;
        $refunded = 0.0;
        foreach ($transactions as $transaction) {
            if ($transaction['status'] === 'success') {
                $received += (float)$transaction['amount'];
            } elseif ($transaction['status'] === 'refund') {
                $refunded += (float)$transaction['amount'];
            }
        }
        $netPaid = max(0, $received - $refunded);
        $services = $this->bookingService->allByBooking((int)$booking['id']);
        $serviceTotal = array_sum(array_map(
            static fn ($item) => (float)$item['subtotal'],
            $services
        ));
        $extensions = $this->booking->getExtensionsForBooking((int)$booking['id']);
        $extensionTotal = array_sum(array_map(
            static fn ($item) => (float)$item['amount'],
            $extensions
        ));

        return view('admin.bookings.invoice', [
            'booking' => $booking,
            'services' => $services,
            'extensions' => $extensions,
            'extensionTotal' => $extensionTotal,
            'transactions' => $transactions,
            'received' => $received,
            'refunded' => $refunded,
            'netPaid' => $netPaid,
            'remaining' => max(0, (float)$booking['total_price'] - $netPaid),
            'pitchTotal' => max(0, (float)$booking['total_price'] - $serviceTotal - $extensionTotal),
        ]);
    }

    /* ============================================================
     *  SỬA LỊCH ĐẶT
     * ============================================================ */
    public function edit($id)
    {
        if (!$this->user->canEdit()) {
            setFlash('error', 'Bạn không có quyền sửa lịch đặt sân');
            redirect('admin/bookings');
            return;
        }

        $booking = $this->booking->find((int)$id);
        if (!$booking) { redirect404(); return; }

        $old   = $_SESSION['old'] ?? [];
        $error = getFlash('error');

        return view('admin.bookings.edit', [
            'booking'         => $booking,
            'pitches'         => $this->pitch->all(),
            'bookingStatuses' => Booking::getBookingStatuses(),
            'paymentStatuses' => Booking::getPaymentStatuses(),
            'paymentMethods'  => Booking::getPaymentMethods(),
            'old'             => $old,
            'error'           => $error,
            'currentUser'     => $this->currentUser(),
            'remaining'       => Booking::calcRemaining($booking['total_price'], $booking['paid_amount']),
            'hours'           => Booking::calcHoursDiff($booking['start_time'], $booking['end_time']),
        ]);
    }

    public function update($id)
    {
        if (!$this->user->canEdit()) {
            setFlash('error', 'Bạn không có quyền sửa lịch đặt sân');
            redirect('admin/bookings');
            return;
        }

        $booking = $this->booking->find((int)$id);
        if (!$booking) { redirect404(); return; }

        $data = $_POST;
        keepOld($data);

        $errors = $this->validateBookingForm($data, 'update', $booking);
        if (!empty($errors)) {
            setFlash('error', reset($errors));
            redirect('admin/bookings/' . $id . '/edit');
            return;
        }

        // Chỉ cập nhật khách hàng khi thay đổi thông tin
        $custId = (int)$booking['customer_id'];
        if (
            !empty($data['customer_name']) ||
            !empty($data['customer_phone'])
        ) {
            $phone = trim($data['customer_phone'] ?? $booking['customer_phone']);
            $name  = trim($data['customer_name']  ?? $booking['customer_name']);
            $email = $data['customer_email'] ?? $booking['customer_email'];
            $newCust = $this->customer->findOrCreate($name, $phone, $email);
            if ($newCust) $custId = (int)$newCust['id'];
        }

        $startTime = $this->normalizeTime($data['start_time']  ?? $booking['start_time']);
        $endTime   = $this->normalizeTime($data['end_time']    ?? $booking['end_time']);

        $update = [
            'customer_id'    => $custId,
            'pitch_id'       => (int)($data['pitch_id'] ?? $booking['pitch_id']),
            'court_number'   => (int)($data['court_number'] ?? $booking['court_number'] ?? 1),
            'booking_date'   => $data['booking_date'] ?? $booking['booking_date'],
            'start_time'     => $startTime,
            'end_time'       => $endTime,
            'total_price'    => (float)($data['total_price'] ?? $booking['total_price']),
            'deposit'        => (float)($data['deposit'] ?? $booking['deposit']),
            'paid_amount'    => (float)($data['paid_amount'] ?? $booking['paid_amount']),
            'payment_method' => $data['payment_method'] ?? $booking['payment_method'],
            'note'           => $data['note'] ?? ($booking['note'] ?? ''),
        ];

        // Trạng thái chỉ cập nhật khi có quyền và hợp lệ
        if (isset($data['status']) && $data['status'] !== $booking['status']) {
            $valid = $this->booking->isValidStatusTransition($booking['status'], $data['status']);
            if (!$valid['ok']) {
                setFlash('error', $valid['message']);
                redirect('admin/bookings/' . $id . '/edit');
                return;
            }
            $update['status'] = $data['status'];
        }

        $result = $this->booking->updateBooking((int)$id, $update);
        if (!$result['success']) {
            setFlash('error', $result['error']);
            redirect('admin/bookings/' . $id . '/edit');
            return;
        }

        if (!empty($update['status']) && $booking['status'] !== $update['status']) {
            $this->sendBookingStatusEmail((int)$id, $update['status']);
        }

        // Nếu quản trị vừa xác nhận tiền cọc (paid_amount >= deposit) và trước đó chưa đủ cọc
        // thì gửi email xác nhận thanh toán cho khách + quản trị.
        $oldPaid = (float)$booking['paid_amount'];
        $newPaid = (float)$update['paid_amount'];
        $deposit = (float)$update['deposit'];
        if ($deposit > 0 && $newPaid >= $deposit && $oldPaid < $deposit) {
            $this->sendDepositConfirmationEmail((int)$id);
        }

        unset($_SESSION['old']);
        setFlash('success', 'Cập nhật lịch đặt sân thành công');
        redirect('admin/bookings/' . $id);
    }

    /* ============================================================
     *  HỦY LỊCH ĐẶT (không xóa)
     * ============================================================ */
    public function cancel($id)
    {
        if (!$this->user->canCancel()) {
            setFlash('error', 'Bạn không có quyền hủy lịch đặt sân');
            redirect('admin/bookings');
            return;
        }

        $booking = $this->booking->find((int)$id);
        if (!$booking) { redirect404(); return; }

        if ($booking['status'] === Booking::STATUS_CANCELLED) {
            setFlash('error', 'Lịch này đã bị hủy trước đó');
            redirect('admin/bookings/' . $id);
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $reason = trim($_POST['cancellation_reason'] ?? '');
            if ($reason === '') {
                setFlash('error', 'Vui lòng nhập lý do hủy lịch');
                redirect('admin/bookings/' . $id . '/cancel');
                return;
            }
            $res = $this->booking->cancel((int)$id, $reason);
            if (!$res['success']) {
                setFlash('error', $res['error']);
                redirect('admin/bookings/' . $id . '/cancel');
                return;
            }
            $this->sendBookingStatusEmail((int)$id, Booking::STATUS_CANCELLED, $reason);
            setFlash('success', 'Lịch đặt #' . $id . ' đã được hủy');
            redirect('admin/bookings/' . $id);
            return;
        }

        $error = getFlash('error');
        return view('admin.bookings.cancel', [
            'booking'     => $booking,
            'error'       => $error,
            'currentUser' => $this->currentUser(),
        ]);
    }

    /* ============================================================
     *  XÓA LỊCH (chỉ ADMIN)
     * ============================================================ */
    public function destroy($id)
    {
        if (!$this->user->canDelete()) {
            setFlash('error', 'Bạn không có quyền xóa lịch đặt sân (chỉ ADMIN)');
            redirect('admin/bookings');
            return;
        }

        $booking = $this->booking->find((int)$id);
        if (!$booking) { redirect404(); return; }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->booking->delete((int)$id);
            setFlash('success', 'Xóa lịch đặt #' . $id . ' thành công');
            redirect('admin/bookings');
            return;
        }

        return view('admin.bookings.delete', [
            'booking'     => $booking,
            'currentUser' => $this->currentUser(),
        ]);
    }

    /* ============================================================
     *  CHUYỂN TRẠNG THÁI NHANH (Xác nhận / Bắt đầu / Hoàn thành)
     * ============================================================ */
    public function confirm($id)
    {
        return $this->quickChangeStatus($id, Booking::STATUS_CONFIRMED, 'Xác nhận lịch thành công');
    }
    public function start($id)
    {
        return $this->checkIn($id);
    }
    public function complete($id)
    {
        return $this->quickChangeStatus($id, Booking::STATUS_COMPLETED, 'Đánh dấu hoàn thành thành công');
    }

    protected function quickChangeStatus($id, $target, $msg)
    {
        if (!$this->user->canConfirm()) {
            setFlash('error', 'Bạn không có quyền thay đổi trạng thái');
            redirect('admin/bookings');
            return;
        }
        $bookingBefore = $this->booking->find((int)$id);
        $previousStatus = $bookingBefore['status'] ?? null;
        $res = $this->booking->changeStatus((int)$id, $target);
        if (!$res['success']) {
            setFlash('error', $res['error']);
        } else {
            setFlash('success', $msg);
            if ($previousStatus !== $target) {
                $this->sendBookingStatusEmail((int)$id, $target);
            }
            if ($target === Booking::STATUS_CONFIRMED || $target === Booking::STATUS_COMPLETED) {
                $isCompleted = $target === Booking::STATUS_COMPLETED;
                $this->notification->createForBookingOwner(
                    (int)$id,
                    $isCompleted ? 'booking_completed' : 'booking_confirmed',
                    $isCompleted ? 'Lượt đặt sân đã hoàn thành' : 'Đơn đặt sân đã được xác nhận',
                    $isCompleted
                        ? 'Đơn #' . (int)$id . ' đã hoàn thành. Bạn có thể gửi đánh giá sân trong lịch sử đặt sân.'
                        : 'Quản lý đã xác nhận đơn đặt sân #' . (int)$id . '.',
                    'booking:status:' . (int)$id . ':' . $target
                );
            }
        }
        $ref = $_SERVER['HTTP_REFERER'] ?? ('admin/bookings/' . $id);
        redirect(str_replace(rtrim(base_url(), '/') . '/', '', $ref));
    }

    /* ============================================================
     *  THÊM THANH TOÁN (từ trang chi tiết)
     * ============================================================ */
    public function addPayment($id)
    {
        if (!$this->user->canUpdatePayment()) {
            setFlash('error', 'Bạn không có quyền cập nhật thanh toán');
            redirect('admin/bookings/' . $id);
            return;
        }
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('admin/bookings/' . $id);
            return;
        }
        if (!isValidCsrfToken($_POST['_csrf_token'] ?? null)) {
            setFlash('error', 'Phiên yêu cầu không hợp lệ hoặc đã hết hạn.');
            redirect('admin/bookings/' . $id);
            return;
        }

        $rawAmount = trim((string)($_POST['payment_amount'] ?? ''));
        $rawAmount = preg_replace('/[^\d]/', '', $rawAmount);
        $amount = ctype_digit($rawAmount) ? (float)$rawAmount : false;
        $method = (string)($_POST['payment_method'] ?? 'cash');
        $payForSeries = !empty($_POST['pay_for_series']);

        if ($amount === false || $amount <= 0 || !array_key_exists($method, Booking::getPaymentMethods())) {
            setFlash('error', 'Số tiền hoặc phương thức thanh toán không hợp lệ.');
            redirect('admin/bookings/' . $id);
            return;
        }

        $booking = $this->booking->find((int)$id);
        if (!$booking) {
            setFlash('error', 'Không tìm thấy lịch đặt sân.');
            redirect('admin/bookings/' . $id);
            return;
        }

        $currentUser = $this->currentUser();
        $recordedBy = isset($currentUser['id']) ? (int)$currentUser['id'] : null;

        // Nếu là thanh toán cho cả gói đặt tháng.
        if ($payForSeries && !empty($booking['series_id'])) {
            $res = $this->booking->addSeriesPayment((int)$booking['series_id'], (float)$amount, $method, $recordedBy);
            if (!$res['success']) {
                setFlash('error', $res['error']);
            } else {
                setFlash('success', 'Đã ghi nhận thanh toán ' . formatMoney($amount) . ' cho cả gói đặt tháng.');
            }
            redirect('admin/bookings/' . $id);
            return;
        }

        $remaining = Booking::calcRemaining((float)$booking['total_price'], (float)$booking['paid_amount']);
        if ($amount > $remaining + 0.0001) {
            setFlash('error', 'Số tiền thanh toán không được vượt quá số còn phải trả.');
            redirect('admin/bookings/' . $id);
            return;
        }

        $res = $this->booking->addPayment((int)$id, (float)$amount, $method, $recordedBy);
        if (!$res['success']) {
            setFlash('error', $res['error']);
        } else {
            setFlash('success', 'Thanh toán ' . formatMoney($amount) . ' thành công');
            // Ghi nhận tiền cọc/thanh toán thành công -> gửi email xác nhận (idempotent, không gửi trùng).
            $this->sendDepositConfirmationEmail((int)$id);
        }
        redirect('admin/bookings/' . $id);
    }

    /* ============================================================
     *  AJAX: KIỂM TRA TRÙNG LỊCH (frontend gọi)
     * ============================================================ */
    public function checkOverlap()
    {
        header('Content-Type: application/json; charset=utf-8');

        $pitchId   = (int)($_GET['pitch_id']    ?? $_POST['pitch_id']    ?? 0);
        $courtNumber = (int)($_GET['court_number'] ?? $_POST['court_number'] ?? 1);
        $date      = trim($_GET['booking_date'] ?? $_POST['booking_date'] ?? '');
        $startTime = $this->normalizeTime($_GET['start_time'] ?? $_POST['start_time'] ?? '00:00');
        $endTime   = $this->normalizeTime($_GET['end_time']   ?? $_POST['end_time']   ?? '00:00');
        $excludeId = (int)($_GET['exclude_id']  ?? $_POST['exclude_id']  ?? 0);

        $errors = [];
        $pitch = $this->pitch->find($pitchId);
        if (!$pitch) $errors[] = 'Sân không tồn tại';
        elseif ($courtNumber < 1 || $courtNumber > max(1, (int)($pitch['field_count'] ?? 1))) $errors[] = 'Sân con không hợp lệ';
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) $errors[] = 'Ngày không hợp lệ';
        $normalizedEnd = $endTime === '00:00:00' ? '24:00:00' : $endTime;
        if ($normalizedEnd <= $startTime) $errors[] = 'Giờ bắt đầu phải nhỏ hơn giờ kết thúc';
        if (!$this->booking->isWithinOperatingHours($startTime, $normalizedEnd)) {
            $errors[] = 'Thời gian đặt ngoài giờ hoạt động';
        }
        if (!empty($errors)) {
            echo json_encode(['ok' => false, 'errors' => $errors], JSON_UNESCAPED_UNICODE);
            return;
        }

        $lockOverlap = $this->pitchLock->checkOverlap($pitchId, $date, $startTime, $endTime, null, $courtNumber);
        if ($lockOverlap) {
            echo json_encode([
                'ok' => false,
                'overlap' => true,
                'locked'  => true,
                'message' => 'Khung giờ này đã bị KHÓA' . (!empty($lockOverlap['reason']) ? ' (Lý do: ' . $lockOverlap['reason'] . ')' : '') . ' ' . substr($lockOverlap['start_time'],0,5) . '-' . substr($lockOverlap['end_time'],0,5),
                'lock' => $lockOverlap,
            ], JSON_UNESCAPED_UNICODE);
            return;
        }

        $overlap = $this->booking->checkOverlap($pitchId, $date, $startTime, $endTime, $excludeId, $courtNumber);
        if ($overlap) {
            echo json_encode([
                'ok' => false,
                'overlap' => true,
                'message' => !empty($overlap['merge_unavailable'])
                    ? 'Sân ghép chỉ đặt được trong ngày và khung giờ đã đăng ký.'
                    : 'Trùng lịch với đơn #' . $overlap['id'] . ' (Khách ' . ($overlap['customer_name'] ?? '') . ' ' . substr($overlap['start_time'],0,5) . '-' . substr($overlap['end_time'],0,5) . ')',
                'booking' => $overlap,
            ], JSON_UNESCAPED_UNICODE);
        } else {
            echo json_encode(['ok' => true, 'overlap' => false, 'message' => 'Khung giờ này trống'], JSON_UNESCAPED_UNICODE);
        }
    }

    /* ============================================================
     *  VALIDATE FORM NHẬP (backend, tiếng Việt rõ ràng)
     * ============================================================ */
    protected function validateBookingForm(array $data, $mode = 'create', $existing = null)
    {
        $errors = [];

        $name  = trim($data['customer_name']  ?? '');
        $phone = trim($data['customer_phone'] ?? '');
        if ($name === '' || mb_strlen($name) < 2) $errors['customer_name'] = 'Vui lòng nhập tên khách hàng (ít nhất 2 ký tự)';
        if ($phone === '') $errors['customer_phone'] = 'Vui lòng nhập số điện thoại khách hàng';
        elseif (!preg_match('/^0[0-9]{9,10}$/', $phone)) $errors['customer_phone'] = 'Số điện thoại không hợp lệ (bắt đầu bằng 0, 10-11 số)';

        if (!empty($data['customer_email'])) {
            if (!filter_var($data['customer_email'], FILTER_VALIDATE_EMAIL)) {
                $errors['customer_email'] = 'Email không hợp lệ';
            }
        }

        $pitchId = (int)($data['pitch_id'] ?? 0);
        $pitch   = $this->pitch->find($pitchId);
        if ($pitchId <= 0 || !$pitch) $errors['pitch_id'] = 'Vui lòng chọn sân hợp lệ';
        elseif ($pitch['status'] !== 'active') $errors['pitch_id'] = 'Sân đã ngưng hoạt động';
        $courtNumber = (int)($data['court_number'] ?? 1);
        if ($pitch && ($courtNumber < 1 || $courtNumber > max(1, (int)($pitch['field_count'] ?? 1)))) {
            $errors['court_number'] = 'Vui lòng chọn sân con hợp lệ';
        }

        $date = trim($data['booking_date'] ?? '');
        if ($date === '') $errors['booking_date'] = 'Vui lòng chọn ngày đặt sân';
        elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !strtotime($date)) {
            $errors['booking_date'] = 'Ngày đặt sân không hợp lệ (định dạng YYYY-MM-DD)';
        } else {
            $today = date('Y-m-d');
            $yesterday = date('Y-m-d', strtotime('-1 day'));
            if ($date <= $yesterday) $errors['booking_date'] = 'Không được đặt lịch trong quá khứ (chỉ được đặt hôm nay hoặc tương lai)';
        }

        $startTime = $this->normalizeTime($data['start_time'] ?? '');
        $endTime   = $this->normalizeTime($data['end_time'] ?? '');
        if ($startTime === '00:00:00' && empty($data['start_time'])) $errors['start_time'] = 'Vui lòng chọn giờ bắt đầu';
        if ($endTime   === '00:00:00' && empty($data['end_time']))   $errors['end_time']   = 'Vui lòng chọn giờ kết thúc';

        if (empty($errors)) {
            $normalizedEnd = $endTime === '00:00:00' ? '24:00:00' : $endTime;
            if ($normalizedEnd <= $startTime) $errors['start_time'] = 'Giờ bắt đầu phải nhỏ hơn giờ kết thúc';
            else if (!$this->booking->isWithinOperatingHours($startTime, $normalizedEnd)) {
                $errors['start_time'] = 'Thời gian đặt nằm ngoài giờ hoạt động của sân';
            }
        }

        if (empty($errors) && $date === date('Y-m-d')) {
            $now = date('H:i:s');
            if ($startTime < $now) {
                // Soft warning: chấp nhận nhưng thông báo nếu cần
                // Ở đây khóa cứng => không cho đặt giờ đã qua trong ngày
                $errors['start_time'] = 'Không được đặt khung giờ đã qua trong ngày';
            }
        }

        $total   = (float)($data['total_price'] ?? 0);
        $deposit = (float)($data['deposit'] ?? 0);
        $paid    = (float)($data['paid_amount'] ?? 0);
        if ($total < 0) $errors['total_price'] = 'Tổng tiền không được âm';
        if ($deposit < 0) $errors['deposit'] = 'Tiền cọc không được âm';
        if ($paid < 0) $errors['paid_amount'] = 'Số tiền đã thanh toán không được âm';
        if ($deposit > $total + 0.0001) $errors['deposit'] = 'Tiền cọc không được lớn hơn tổng tiền';
        if ($paid > $total + 0.0001) $errors['paid_amount'] = 'Tiền đã thanh toán không được lớn hơn tổng tiền';

        if (!empty($data['payment_method'])) {
            $methods = array_keys(Booking::getPaymentMethods());
            if (!in_array($data['payment_method'], $methods)) $errors['payment_method'] = 'Phương thức thanh toán không hợp lệ';
        }

        if (!empty($data['status']) && $mode === 'create') {
            if (!array_key_exists($data['status'], Booking::getBookingStatuses())) {
                $errors['status'] = 'Trạng thái không hợp lệ';
            }
        }

        // Kiểm tra trùng lịch (đã có transaction lúc create, nhưng validate trước cho UX)
        if (empty($errors) && $pitch) {
            $excludeId = $existing ? (int)$existing['id'] : null;
            $statusCur = $existing['status'] ?? null;
            if ($statusCur !== Booking::STATUS_CANCELLED) {
                $lockOverlap = $this->pitchLock->checkOverlap($pitchId, $date, $startTime, $endTime, null, $courtNumber);
                if ($lockOverlap) {
                    $errors['_overlap'] = 'Khung giờ này đã bị KHÓA'
                        . (!empty($lockOverlap['reason']) ? ' (Lý do: ' . $lockOverlap['reason'] . ')' : '')
                        . ' (' . substr($lockOverlap['start_time'],0,5) . ' đến ' . substr($lockOverlap['end_time'],0,5) . ')';
                }
                if (empty($errors)) {
                    $overlap = $this->booking->checkOverlap($pitchId, $date, $startTime, $endTime, $excludeId, $courtNumber);
                    if ($overlap) {
                        $errors['_overlap'] = 'Khung giờ này đã có khách đặt: đơn #' . $overlap['id']
                            . ' - Khách ' . ($overlap['customer_name'] ?? '')
                            . ' (' . substr($overlap['start_time'],0,5) . ' đến ' . substr($overlap['end_time'],0,5) . ')';
                    }
                }
            }
        }

        return $errors;
    }

    /* ============================================================
     *  KHÓA / MỞ KHÓA KHUNG GIỜ (LOCK / UNLOCK TIME SLOT)
     *  - ADMIN được phép
     *  - Form khóa: pitch_id, date, start_time, end_time, reason
     *  - Mở khóa: Xóa record trong pitch_locks
     * ============================================================ */
    public function showLockForm()
    {
        if (!$this->user->canCreate()) {
            setFlash('error', 'Bạn không có quyền khóa khung giờ');
            redirect('admin/bookings/calendar');
            return;
        }

        $pitchId = (int)($_GET['pitch_id'] ?? 0);
        $courtNumber = (int)($_GET['court_number'] ?? 1);
        $date    = trim($_GET['date']      ?? date('Y-m-d'));
        $start   = trim($_GET['start_time'] ?? '');
        $end     = trim($_GET['end_time']   ?? '');

        $error = getFlash('error');
        return view('admin.bookings.lock_form', [
            'pitches'     => $this->pitch->all('active'),
            'pitchId'     => $pitchId,
            'courtNumber' => max(1, $courtNumber),
            'date'        => $date,
            'startDefault'=> $start,
            'endDefault'  => $end,
            'error'       => $error,
            'currentUser' => $this->currentUser(),
        ]);
    }

    public function storeLock()
    {
        if (!$this->user->canCreate()) {
            setFlash('error', 'Bạn không có quyền khóa khung giờ');
            redirect('admin/bookings/calendar');
            return;
        }

        $data = $_POST;
        $pitchId   = (int)($data['pitch_id'] ?? 0);
        $courtNumber = (int)($data['court_number'] ?? 1);
        $date      = trim($data['lock_date'] ?? '');
        $startTime = $this->normalizeTime($data['start_time'] ?? '');
        $endTime   = $this->normalizeTime($data['end_time']   ?? '');
        $reason    = trim($data['reason'] ?? '');

        $errors = [];
        $pitch = $this->pitch->find($pitchId);
        if (!$pitchId || !$pitch) $errors[] = 'Vui lòng chọn sân hợp lệ';
        elseif ($courtNumber < 1 || $courtNumber > max(1, (int)($pitch['field_count'] ?? 1))) $errors[] = 'Vui lòng chọn sân con hợp lệ';
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !strtotime($date)) $errors[] = 'Ngày không hợp lệ';
        else {
            $today = date('Y-m-d');
            if ($date < date('Y-m-d', strtotime('-1 day'))) $errors[] = 'Không khóa khung giờ trong quá khứ';
        }
        if ($startTime === '00:00:00' && empty($data['start_time'])) $errors[] = 'Vui lòng chọn giờ bắt đầu';
        $normalizedEnd = $endTime === '00:00:00' ? '24:00:00' : $endTime;
        if ($normalizedEnd <= $startTime) $errors[] = 'Giờ bắt đầu phải nhỏ hơn giờ kết thúc';
        if (!$this->booking->isWithinOperatingHours($startTime, $normalizedEnd)) {
            $errors[] = 'Thời gian khóa phải nằm trong giờ hoạt động của sân';
        }

        if (!empty($errors)) {
            setFlash('error', reset($errors));
            redirect('admin/pitch-lock/create?pitch_id=' . $pitchId . '&date=' . $date);
            return;
        }

        $existLock = $this->pitchLock->checkOverlap($pitchId, $date, $startTime, $endTime, null, $courtNumber);
        if ($existLock) {
            setFlash('error', 'Khung giờ này đã khóa rồi (#' . $existLock['id'] . ')');
            redirect('admin/pitch-lock/create?pitch_id=' . $pitchId . '&date=' . $date);
            return;
        }

        $bookingOverlap = $this->booking->checkOverlap($pitchId, $date, $startTime, $endTime, null, $courtNumber);
        if ($bookingOverlap) {
            setFlash('error', 'Không thể khóa: đã có lịch đặt #' . $bookingOverlap['id'] . '. Hãy hủy lịch đặt trước.');
            redirect('admin/pitch-lock/create?pitch_id=' . $pitchId . '&date=' . $date);
            return;
        }

        $res = $this->pitchLock->create([
            'pitch_id'   => $pitchId,
            'court_number' => $courtNumber,
            'lock_date'  => $date,
            'start_time' => $startTime,
            'end_time'   => $endTime,
            'reason'     => $reason ?: null,
            'created_by' => $this->currentUserId(),
        ]);

        if (!$res['success']) {
            setFlash('error', $res['error']);
            redirect('admin/pitch-lock/create?pitch_id=' . $pitchId . '&date=' . $date);
            return;
        }

        setFlash('success', 'Khóa khung giờ thành công (#' . $res['id'] . ')');
        redirect('admin/bookings/calendar?date=' . $date . '&pitch_id=' . $pitchId);
    }

    public function unlockSlot($id)
    {
        if (!$this->user->canCreate()) {
            setFlash('error', 'Bạn không có quyền mở khóa khung giờ');
            redirect('admin/bookings/calendar');
            return;
        }

        $lock = $this->pitchLock->find((int)$id);
        if (!$lock) { redirect404(); return; }
        if (!empty($lock['pitch_merge_id'])) {
            setFlash('error', 'Khung giờ này thuộc lịch ghép sân. Hãy hủy lịch trong mục Quản lý ghép sân.');
            redirect('admin/pitch-merges');
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->pitchLock->delete((int)$id);
            setFlash('success', 'Đã mở khóa khung giờ #' . $id);
            $ref = $_SERVER['HTTP_REFERER'] ?? ('admin/bookings/calendar?date=' . $lock['lock_date']);
            redirect(str_replace(rtrim(base_url(), '/') . '/', '', $ref));
            return;
        }

        $error = getFlash('error');
        return view('admin.bookings.unlock_confirm', [
            'lock'        => $lock,
            'error'       => $error,
            'currentUser' => $this->currentUser(),
        ]);
    }

    /* ============================================================
     *  HÀM TIỆN ÍCH
     * ============================================================ */
    protected function normalizeTime($t)
    {
        $t = trim($t ?? '');
        if ($t === '') return '00:00:00';
        if (preg_match('/^\d{2}:\d{2}$/', $t)) return $t . ':00';
        if (preg_match('/^\d{2}:\d{2}:\d{2}$/', $t)) return $t;
        return '00:00:00';
    }
}
