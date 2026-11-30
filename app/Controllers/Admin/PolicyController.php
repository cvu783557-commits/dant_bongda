<?php

namespace App\Controllers\Admin;

use App\Controller;
use App\Models\Policy;
use App\Models\User;

class PolicyController extends Controller
{
    protected $policy;
    protected $user;

    public function __construct()
    {
        $this->policy = new Policy();
        $this->user = new User();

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

    public function edit()
    {
        $policy = $this->policy->get();
        if (!$policy) {
            throw new \RuntimeException('Chưa có nội dung chính sách. Hãy chạy migration chính sách trước.');
        }

        return view('admin.policies.edit', [
            'policy' => $policy,
            'currentUser' => $this->user->getActiveUser(),
            'success' => getFlash('success'),
            'error' => getFlash('error'),
            'csrfToken' => csrfToken(),
        ]);
    }

    public function update()
    {
        if (!isValidCsrfToken($_POST['_csrf_token'] ?? null)) {
            setFlash('error', 'Phiên làm việc không hợp lệ hoặc đã hết hạn. Vui lòng thử lại.');
            redirect('admin/policies');
            return;
        }

        $titleInput = $_POST['title'] ?? '';
        $contentInput = $_POST['content'] ?? '';
        if (!is_string($titleInput) || !is_string($contentInput)) {
            setFlash('error', 'Dữ liệu chính sách không hợp lệ.');
            redirect('admin/policies');
            return;
        }

        $title = trim($titleInput);
        $content = trim($contentInput);
        if ($title === '' || mb_strlen($title, 'UTF-8') > 150) {
            setFlash('error', 'Tiêu đề không được để trống và tối đa 150 ký tự.');
            redirect('admin/policies');
            return;
        }
        if ($content === '' || mb_strlen($content, 'UTF-8') > 30000) {
            setFlash('error', 'Nội dung không được để trống và tối đa 30.000 ký tự.');
            redirect('admin/policies');
            return;
        }

        $this->policy->update($title, $content);
        setFlash('success', 'Đã cập nhật chính sách.');
        redirect('admin/policies');
    }
}
