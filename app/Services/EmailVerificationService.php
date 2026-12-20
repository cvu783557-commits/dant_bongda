<?php

namespace App\Services;

use App\Models\User;

class EmailVerificationService
{
    private User $user;
    private EmailVerificationNotifier $notifier;

    public function __construct()
    {
        $this->user = new User();
        $this->notifier = new EmailVerificationNotifier();
    }

    public function send(int $userId, string $email): bool
    {
        $token = bin2hex(random_bytes(32));
        $this->user->setPendingEmailVerification($userId, $email, hash('sha256', $token));

        return $this->notifier->send($email, $token);
    }
}
