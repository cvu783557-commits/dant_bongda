<?php

namespace App\Controllers\Admin;

use App\Controller;
use App\Models\Notification;
use App\Models\PitchMerge;
use App\Models\PitchMergeRequest;
use App\Models\User;

class PitchMergeController extends Controller
{
    private $pitchMerge;
    private $pitchMergeRequest;
    private $user;
    private $notification;

    public function __construct()
    {
        $this->pitchMerge = new PitchMerge();
        $this->pitchMergeRequest = new PitchMergeRequest();
        $this->user = new User();
        $this->notification = new Notification();

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (!$this->user->canAccessAdmin()) {
            if (!$this->user->getActiveUser()) {
                setFlash('error', 'Vui lòng đăng nhập bằng tài khoản ADMIN để truy cập trang quản lý');
                redirect('login');
            }
            setFlash('error', 'Tài khoản USER không có quyền truy cập trang quản trị.');
            redirect('/');
        }
    }

    public function index()
    {
        $eligiblePitches = $this->pitchMerge->eligiblePitches();
        $pitches = [];
        for ($i = 0; $i < count($eligiblePitches) && count($pitches) < 2; $i++) {
            $firstPitch = $eligiblePitches[$i];
            if ((int)$firstPitch['type'] !== 7 || trim((string)$firstPitch['address']) === '') {
                continue;
            }
            for ($j = $i + 1; $j < count($eligiblePitches); $j++) {
                $secondPitch = $eligiblePitches[$j];
                if ((int)$secondPitch['type'] === 7
                    && trim((string)$secondPitch['address']) === trim((string)$firstPitch['address'])) {
                    $pitches = [$firstPitch, $secondPitch];
                    break 2;
                }
            }
        }

        $requests = $this->pitchMergeRequest->allForAdmin();
        foreach ($requests as &$request) {
            if ($request['status'] === 'pending') {
                $request['pitches'] = $this->pitchMerge->pitchesForWindow(
                    $request['merge_date'],
                    $request['start_time'],
                    $request['end_time']
                );
            }
        }
        unset($request);

        return view('admin.pitches.merges', [
            'merges' => $this->pitchMerge->all(),
            'pitches' => $pitches,
            'requests' => $requests,
            'success' => getFlash('success'),
            'error' => getFlash('error'),
            'currentUser' => $this->user->getActiveUser(),
            'csrfToken' => csrfToken(),
        ]);
    }

    public function store()
    {
        if (!$this->user->canCreate()) {
            setFlash('error', 'Bạn không có quyền tạo lịch ghép sân.');
            redirect('admin/pitch-merges');
            return;
        }
        if (!isValidCsrfToken($_POST['_csrf_token'] ?? null)) {
            setFlash('error', 'Phiên làm việc không hợp lệ hoặc đã hết hạn. Vui lòng thử lại.');
            redirect('admin/pitch-merges');
            return;
        }

        $pitchIds = $_POST['pitch_ids'] ?? null;
        $name = $_POST['name'] ?? '';
        $date = $_POST['merge_date'] ?? '';
        $startTime = $_POST['start_time'] ?? '';
        $endTime = $_POST['end_time'] ?? '';
        $price = $_POST['price_per_hour'] ?? '';
        $mergedType = $_POST['merged_type'] ?? 'sum';

        if (!is_array($pitchIds)
            || count($pitchIds) < 2
            || count(array_filter($pitchIds, static function ($id) {
                return !is_string($id) || !preg_match('/^\d+:\d+$/', $id);
            })) > 0) {
            setFlash('error', 'Chọn ít nhất hai sân hợp lệ để ghép.');
            redirect('admin/pitch-merges');
            return;
        }
        if (!is_string($name) || mb_strlen(trim($name), 'UTF-8') > 100) {
            setFlash('error', 'Tên sân ghép không hợp lệ (tối đa 100 ký tự).');
            redirect('admin/pitch-merges');
            return;
        }
        if (!is_string($date)
            || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)
            || !checkdate((int)substr($date, 5, 2), (int)substr($date, 8, 2), (int)substr($date, 0, 4))
            || $date < date('Y-m-d')) {
            setFlash('error', 'Ngày ghép phải là hôm nay hoặc một ngày trong tương lai.');
            redirect('admin/pitch-merges');
            return;
        }
        if (!is_string($startTime) || !is_string($endTime)
            || !preg_match('/^(?:0[6-9]|1\d|2[0-2]):00$/', $startTime)
            || !preg_match('/^(?:0[7-9]|1\d|2[0-3]):00$/', $endTime)
            || $endTime <= $startTime) {
            setFlash('error', 'Chọn khung giờ nguyên tiếng hợp lệ từ 06:00 đến 23:00.');
            redirect('admin/pitch-merges');
            return;
        }
        if ($date === date('Y-m-d') && strtotime($date . ' ' . $startTime) <= time()) {
            setFlash('error', 'Giờ bắt đầu của lịch ghép phải còn trong tương lai.');
            redirect('admin/pitch-merges');
            return;
        }
        if (!is_string($price) || !preg_match('/^\d{1,12}$/', $price)) {
            setFlash('error', 'Giá sân ghép phải là số nguyên không âm.');
            redirect('admin/pitch-merges');
            return;
        }
        if (!is_string($mergedType) || !in_array($mergedType, ['sum', '11'], true)) {
            setFlash('error', 'Chọn loại sân ghép hợp lệ.');
            redirect('admin/pitch-merges');
            return;
        }
        if ($mergedType === '11' && count($pitchIds) !== 2) {
            setFlash('error', 'Sân 11 người phải được ghép từ đúng hai sân thành phần.');
            redirect('admin/pitch-merges');
            return;
        }

        $result = $this->pitchMerge->create([
            'pitch_ids' => array_values($pitchIds),
            'merged_type' => $mergedType,
            'name' => trim($name),
            'merge_date' => $date,
            'start_time' => $startTime . ':00',
            'end_time' => $endTime . ':00',
            'price_per_hour' => (int)$price,
        ], (int)($this->user->getActiveUser()['id'] ?? 0));

        if (!$result['success']) {
            setFlash('error', $result['error']);
            redirect('admin/pitch-merges');
            return;
        }

        setFlash(
            'success',
            'Đã tạo lịch ghép ' . $result['name'] . ' (' . $result['capacity'] . ' người, '
            . number_format($result['price_per_hour'], 0, ',', '.') . 'đ/giờ).'
        );
        redirect('admin/pitch-merges');
    }

    public function cancel($id)
    {
        if (!$this->user->canCreate()) {
            setFlash('error', 'Bạn không có quyền hủy lịch ghép sân.');
            redirect('admin/pitch-merges');
            return;
        }
        if (!isValidCsrfToken($_POST['_csrf_token'] ?? null)) {
            setFlash('error', 'Phiên làm việc không hợp lệ hoặc đã hết hạn. Vui lòng thử lại.');
            redirect('admin/pitch-merges');
            return;
        }

        $result = $this->pitchMerge->cancel((int)$id);
        if (!$result['success']) {
            setFlash('error', $result['error']);
            redirect('admin/pitch-merges');
            return;
        }

        setFlash('success', 'Đã hủy lịch ghép sân.');
        redirect('admin/pitch-merges');
    }

    public function assignRequest($id)
    {
        if (!$this->user->canCreate()) {
            setFlash('error', 'Bạn không có quyền ghép sân cho yêu cầu.');
            redirect('admin/pitch-merges');
            return;
        }
        if (!isValidCsrfToken($_POST['_csrf_token'] ?? null)) {
            setFlash('error', 'Phiên làm việc không hợp lệ hoặc đã hết hạn. Vui lòng thử lại.');
            redirect('admin/pitch-merges');
            return;
        }

        $pitchIds = $_POST['pitch_ids'] ?? null;
        if (!is_array($pitchIds) || count($pitchIds) !== 2
            || count(array_filter($pitchIds, static function ($value) {
                return !is_string($value) || !preg_match('/^\d+:\d+$/', $value);
            })) > 0) {
            setFlash('error', 'Chọn đúng hai sân hợp lệ để ghép yêu cầu.');
            redirect('admin/pitch-merges');
            return;
        }
        $name = $_POST['name'] ?? '';
        $price = $_POST['price_per_hour'] ?? '';
        if (!is_string($name) || mb_strlen(trim($name), 'UTF-8') > 100) {
            setFlash('error', 'Tên sân ghép không hợp lệ (tối đa 100 ký tự).');
            redirect('admin/pitch-merges');
            return;
        }
        if (!is_string($price) || !preg_match('/^\d{1,12}$/', $price)) {
            setFlash('error', 'Giá sân ghép phải là số nguyên không âm.');
            redirect('admin/pitch-merges');
            return;
        }

        $result = $this->pitchMerge->assignRequest((int)$id, [
            'pitch_ids' => array_values($pitchIds),
            'name' => trim($name),
            'price_per_hour' => (int)$price,
        ], (int)($this->user->getActiveUser()['id'] ?? 0));
        if (!$result['success']) {
            setFlash('error', $result['error']);
            redirect('admin/pitch-merges');
            return;
        }

        $this->notification->createForUser(
            (int)$result['user_id'],
            'pitch_merge_request',
            'Yêu cầu sân 11 đã được ghép',
            'Admin đã chọn sân và chốt giá. Vui lòng mở yêu cầu để tiếp tục đặt sân, thanh toán cọc 30%.',
            route('pitches/book-11'),
            'pitch_merge_request_matched_' . (int)$id
        );
        setFlash('success', 'Đã ghép thành sân 11. Khách hàng có thể tiếp tục đặt và cọc 30%.');
        redirect('admin/pitch-merges');
    }

    public function rejectRequest($id)
    {
        if (!$this->user->canCreate()) {
            setFlash('error', 'Bạn không có quyền xử lý yêu cầu ghép sân.');
            redirect('admin/pitch-merges');
            return;
        }
        if (!isValidCsrfToken($_POST['_csrf_token'] ?? null)) {
            setFlash('error', 'Phiên làm việc không hợp lệ hoặc đã hết hạn. Vui lòng thử lại.');
            redirect('admin/pitch-merges');
            return;
        }

        $result = $this->pitchMergeRequest->reject((int)$id);
        if (!$result['success']) {
            setFlash('error', $result['error']);
            redirect('admin/pitch-merges');
            return;
        }

        $this->notification->createForUser(
            (int)$result['user_id'],
            'pitch_merge_request',
            'Yêu cầu sân 11 chưa thể ghép',
            'Admin hiện chưa thể ghép sân theo yêu cầu này. Vui lòng xem lại yêu cầu hoặc gửi khung giờ khác.',
            route('pitches/book-11'),
            'pitch_merge_request_rejected_' . (int)$id
        );
        setFlash('success', 'Đã từ chối yêu cầu sân 11.');
        redirect('admin/pitch-merges');
    }
}
