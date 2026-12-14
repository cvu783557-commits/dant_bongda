<?php

namespace App\Services;

use eftec\bladeone\BladeOne;

class EmailVerificationNotifier
{
    private Mailer $mailer;
    private BladeOne $blade;

    public function __construct()
    {
        $this->mailer = new Mailer();
        $root = dirname(__DIR__, 2);
        $this->blade = new BladeOne($root . '/views', $root . '/storage/compiles', BladeOne::MODE_AUTO);
    }

    public function send(string $email, string $token): bool
    {
        $siteName = trim((string)($_ENV['MAIL_FROM_NAME'] ?? ($_ENV['APP_NAME'] ?? 'Đặt sân bóng')));
        $html = $this->blade->run('emails.verify_email', [
            'siteName' => $siteName,
            'verificationUrl' => route('verify-email/' . $token),
        ]);

        $result = $this->mailer->send(
            $email,
            'Xác thực địa chỉ email - ' . $siteName,
            $html
        );
        if (!$result['success']) {
            error_log('EmailVerificationNotifier: không gửi được email xác thực.');
        }

        return $result['success'];
    }
}
