<?php

namespace App\Controllers\Admin;

use App\Controller;
use App\Models\User;
use App\Services\EmailVerificationService;

class AuthController extends Controller
{
    protected $user;

    protected function redirectForUser($user)
    {
        redirect(($user['role'] ?? '') === 'ADMIN' ? 'admin/bookings' : '');
    }

    public function __construct()
    {
        $this->user = new User();
    }

    public function loginForm()
    {
        if ($this->user->getActiveUser()) {
            $this->redirectForUser($this->user->getActiveUser());
            return;
        }

        $success = getFlash('success');
        $error   = getFlash('error');

        return view('admin.auth.login', [
            'success' => $success,
            'error'   => $error,
            'old'     => $_SESSION['old'] ?? [],
            'csrfToken' => csrfToken(),
        ]);
    }

    public function registerForm()
    {
        if ($this->user->getActiveUser()) {
            $this->redirectForUser($this->user->getActiveUser());
            return;
        }

        return view('admin.auth.register', [
            'success' => getFlash('success'),
            'error' => getFlash('error'),
            'old' => $_SESSION['old'] ?? [],
            'csrfToken' => csrfToken(),
        ]);
    }

    public function register()
    {
        if ($this->user->getActiveUser()) {
            $this->redirectForUser($this->user->getActiveUser());
            return;
        }

        if (!isValidCsrfToken($_POST['_csrf_token'] ?? null)) {
            setFlash('error', 'Phiên đăng ký không hợp lệ hoặc đã hết hạn. Vui lòng thử lại.');
            redirect('admin/register');
            return;
        }

        $data = $_POST;
        keepOld([
            'username' => trim($data['username'] ?? ''),
            'full_name' => trim($data['full_name'] ?? ''),
            'phone' => trim($data['phone'] ?? ''),
            'email' => trim($data['email'] ?? ''),
        ]);

        $username = trim($data['username'] ?? '');
        $fullName = trim($data['full_name'] ?? '');
        $phone = trim($data['phone'] ?? '');
        $email = trim($data['email'] ?? '');
        $password = $data['password'] ?? '';
        $passwordConfirm = $data['password_confirmation'] ?? '';

        if (!preg_match('/^[A-Za-z0-9_.-]{3,30}$/', $username)) {
            setFlash('error', 'Tên đăng nhập phải có 3–30 ký tự, chỉ gồm chữ không dấu, số, dấu chấm, gạch dưới hoặc gạch ngang.');
            redirect('admin/register');
            return;
        }
        if ($fullName === '' || mb_strlen($fullName) > 100) {
            setFlash('error', 'Vui lòng nhập họ tên không quá 100 ký tự.');
            redirect('admin/register');
            return;
        }
        if ($phone !== '' && mb_strlen($phone) > 20) {
            setFlash('error', 'Số điện thoại không được vượt quá 20 ký tự.');
            redirect('admin/register');
            return;
        }
        if ($email === '' || mb_strlen($email) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            setFlash('error', 'Vui lòng nhập email hợp lệ không quá 100 ký tự.');
            redirect('admin/register');
            return;
        }
        if (strlen($password) < 8) {
            setFlash('error', 'Mật khẩu phải có ít nhất 8 ký tự.');
            redirect('admin/register');
            return;
        }
        if ($password !== $passwordConfirm) {
            setFlash('error', 'Mật khẩu xác nhận không khớp.');
            redirect('admin/register');
            return;
        }
        if ($this->user->usernameExists($username)) {
            setFlash('error', 'Tên đăng nhập đã được sử dụng.');
            redirect('admin/register');
            return;
        }
        if ($this->user->emailExists($email)) {
            setFlash('error', 'Email này đã được dùng cho tài khoản khác.');
            redirect('admin/register');
            return;
        }

        try {
            $userId = $this->user->register($username, $password, $fullName, $phone, $email);
        } catch (\Doctrine\DBAL\Exception\UniqueConstraintViolationException $e) {
            setFlash('error', 'Tên đăng nhập đã được sử dụng.');
            redirect('admin/register');
            return;
        }

        try {
            $verificationSent = (new EmailVerificationService())->send($userId, $email);
        } catch (\Throwable $e) {
            error_log('Không thể gửi email xác thực tài khoản #' . $userId . ': ' . $e->getMessage());
            $verificationSent = false;
        }

        unset($_SESSION['old']);
        $user = $this->user->findByUsername($username);
        if (!$user || ($user['status'] ?? '') !== 'active') {
            setFlash('error', 'Không thể kích hoạt tài khoản sau khi đăng ký. Vui lòng đăng nhập lại.');
            redirect('login');
            return;
        }

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        session_regenerate_id(true);
        $_SESSION['auth_user_id'] = (int)$user['id'];
        $_SESSION['auth_username'] = $user['username'];
        $_SESSION['auth_role'] = $user['role'];
        $_SESSION['auth_full_name'] = $user['full_name'];

        unset($_SESSION['old']);
        if ($verificationSent) {
            setFlash('success', 'Đăng ký thành công. Hãy xác thực email để bắt đầu đặt sân.');
        } else {
            setFlash('error', 'Tài khoản đã tạo nhưng email xác thực chưa gửi được. Vào Thông tin tài khoản để gửi lại.');
        }
        redirect('my-account');
    }

    public function verifyEmailForm(string $token)
    {
        $tokenValid = preg_match('/^[a-f0-9]{64}$/', $token) === 1
            && $this->user->isEmailVerificationTokenValid($token);

        return view('admin.auth.verify_email', [
            'token' => $token,
            'tokenValid' => $tokenValid,
            'csrfToken' => csrfToken(),
        ]);
    }

    public function verifyEmail(string $token)
    {
        if (!isValidCsrfToken($_POST['_csrf_token'] ?? null)) {
            setFlash('error', 'Phiên xác thực không hợp lệ hoặc đã hết hạn. Vui lòng thử lại.');
            redirect('login');
            return;
        }

        if (preg_match('/^[a-f0-9]{64}$/', $token) !== 1 || !$this->user->verifyEmailToken($token)) {
            setFlash('error', 'Liên kết xác thực không hợp lệ hoặc đã hết hạn. Vui lòng gửi lại yêu cầu.');
            redirect($this->user->getActiveUser() ? 'my-account' : 'login');
            return;
        }

        setFlash('success', 'Email đã được xác thực. Bạn có thể đặt sân và nhận thông báo qua email.');
        redirect($this->user->getActiveUser() ? 'my-account' : 'login');
    }

    public function login()
    {
        if ($this->user->getActiveUser()) {
            $this->redirectForUser($this->user->getActiveUser());
            return;
        }

        if (!isValidCsrfToken($_POST['_csrf_token'] ?? null)) {
            setFlash('error', 'Phiên đăng nhập không hợp lệ hoặc đã hết hạn. Vui lòng thử lại.');
            redirect('admin/login');
            return;
        }

        $data = $_POST;
        keepOld(['username' => trim($data['username'] ?? '')]);

        $username = trim($data['username'] ?? '');
        $password = $data['password'] ?? '';

        if ($username === '' || $password === '') {
            setFlash('error', 'Vui lòng nhập tên đăng nhập và mật khẩu');
            redirect('admin/login');
            return;
        }

        $user = $this->user->verify($username, $password);
        if (!$user) {
            setFlash('error', 'Tên đăng nhập hoặc mật khẩu không đúng');
            redirect('admin/login');
            return;
        }

        if (($user['status'] ?? '') !== 'active') {
            $message = ($user['status'] ?? '') === 'pending'
                ? 'Tài khoản chưa được kích hoạt. Vui lòng đăng ký lại hoặc liên hệ quản trị.'
                : 'Tài khoản của bạn đã bị khóa, vui lòng liên hệ quản trị.';
            setFlash('error', $message);
            redirect('admin/login');
            return;
        }

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        session_regenerate_id(true);
        $_SESSION['auth_user_id'] = (int)$user['id'];
        $_SESSION['auth_username'] = $user['username'];
        $_SESSION['auth_role']     = $user['role'];
        $_SESSION['auth_full_name']= $user['full_name'];

        unset($_SESSION['old']);
        setFlash('success', 'Đăng nhập thành công.');
        $this->redirectForUser($user);
    }

    public function logout()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST'
            && !isValidCsrfToken($_POST['_csrf_token'] ?? null)) {
            setFlash('error', 'Phiên đăng xuất không hợp lệ hoặc đã hết hạn.');
            redirect('login');
            return;
        }

        foreach (['auth_user_id', 'auth_username', 'auth_role', 'auth_full_name'] as $k) {
            if (isset($_SESSION[$k])) unset($_SESSION[$k]);
        }

        setFlash('success', 'Bạn đã đăng xuất khỏi hệ thống');
        redirect('login');
    }
}
