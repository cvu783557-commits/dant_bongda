<?php

namespace App\Controllers;

use App\Controller;
use App\Models\PitchMergeRequest;
use App\Models\User;

class PitchMergeRequestController extends Controller
{
    private $requests;
    private $user;

    public function __construct()
    {
        $this->requests = new PitchMergeRequest();
        $this->user = new User();
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    public function index()
    {
        $currentUser = $this->user->getActiveUser();
        if (!$currentUser || ($currentUser['role'] ?? '') !== 'USER') {
            setFlash('error', 'Vui lòng đăng nhập tài khoản khách hàng để đặt sân 11.');
            redirect('login');
            return;
        }

        return view('pitches.requests.11', [
            'requests' => $this->requests->forUser((int)$currentUser['id']),
            'currentUser' => $currentUser,
            'old' => $_SESSION['old'] ?? [],
            'success' => getFlash('success'),
            'error' => getFlash('error'),
            'csrfToken' => csrfToken(),
        ]);
    }

    public function store()
    {
        $currentUser = $this->user->getActiveUser();
        if (!$currentUser || ($currentUser['role'] ?? '') !== 'USER') {
            setFlash('error', 'Vui lòng đăng nhập tài khoản khách hàng để đặt sân 11.');
            redirect('login');
            return;
        }
        if (!isValidCsrfToken($_POST['_csrf_token'] ?? null)) {
            setFlash('error', 'Phiên làm việc không hợp lệ hoặc đã hết hạn. Vui lòng thử lại.');
            redirect('pitches/book-11');
            return;
        }

        $data = [
            'customer_name' => $_POST['customer_name'] ?? '',
            'customer_phone' => $_POST['customer_phone'] ?? '',
            'customer_email' => $_POST['customer_email'] ?? '',
            'merge_date' => $_POST['merge_date'] ?? '',
            'start_time' => $_POST['start_time'] ?? '',
            'end_time' => $_POST['end_time'] ?? '',
            'note' => $_POST['note'] ?? '',
        ];
        keepOld($data);

        if (!is_string($data['customer_name']) || mb_strlen(trim($data['customer_name']), 'UTF-8') < 2
            || mb_strlen(trim($data['customer_name']), 'UTF-8') > 100) {
            setFlash('error', 'Họ tên phải từ 2 đến 100 ký tự.');
            redirect('pitches/book-11');
            return;
        }
        if (!is_string($data['customer_phone']) || !preg_match('/^0[0-9]{9,10}$/', $data['customer_phone'])) {
            setFlash('error', 'Số điện thoại không hợp lệ.');
            redirect('pitches/book-11');
            return;
        }
        if (!is_string($data['customer_email'])
            || ($data['customer_email'] !== '' && !filter_var($data['customer_email'], FILTER_VALIDATE_EMAIL))) {
            setFlash('error', 'Email không hợp lệ.');
            redirect('pitches/book-11');
            return;
        }

        $date = $data['merge_date'];
        if (!is_string($date) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)
            || !checkdate((int)substr($date, 5, 2), (int)substr($date, 8, 2), (int)substr($date, 0, 4))
            || $date < date('Y-m-d')) {
            setFlash('error', 'Ngày đặt phải là hôm nay hoặc một ngày trong tương lai.');
            redirect('pitches/book-11');
            return;
        }
        if (!is_string($data['start_time']) || !is_string($data['end_time'])
            || !preg_match('/^(?:0[6-9]|1\d|2[0-2]):00$/', $data['start_time'])
            || !preg_match('/^(?:0[7-9]|1\d|2[0-3]):00$/', $data['end_time'])
            || $data['end_time'] <= $data['start_time']) {
            setFlash('error', 'Chọn khung giờ nguyên tiếng hợp lệ từ 06:00 đến 23:00.');
            redirect('pitches/book-11');
            return;
        }
        if ($date === date('Y-m-d') && strtotime($date . ' ' . $data['start_time']) <= time()) {
            setFlash('error', 'Giờ bắt đầu phải còn trong tương lai.');
            redirect('pitches/book-11');
            return;
        }
        if (!is_string($data['note']) || mb_strlen(trim($data['note']), 'UTF-8') > 500) {
            setFlash('error', 'Ghi chú không được vượt quá 500 ký tự.');
            redirect('pitches/book-11');
            return;
        }

        $result = $this->requests->create((int)$currentUser['id'], [
            'customer_name' => trim($data['customer_name']),
            'customer_phone' => trim($data['customer_phone']),
            'customer_email' => trim($data['customer_email']),
            'merge_date' => $date,
            'start_time' => $data['start_time'] . ':00',
            'end_time' => $data['end_time'] . ':00',
            'note' => trim($data['note']),
        ]);
        if (!$result['success']) {
            setFlash('error', $result['error']);
            redirect('pitches/book-11');
            return;
        }

        unset($_SESSION['old']);
        setFlash('success', 'Đã gửi yêu cầu đặt sân 11. Admin sẽ kiểm tra hai sân trống trước khi ghép.');
        redirect('pitches/book-11');
    }
}
