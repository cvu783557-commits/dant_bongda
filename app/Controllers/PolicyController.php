<?php

namespace App\Controllers;

use App\Controller;
use App\Models\Notification;
use App\Models\Policy;
use App\Models\User;

class PolicyController extends Controller
{
    public function index()
    {
        $policy = (new Policy())->get();
        if (!$policy) {
            throw new \RuntimeException('Chưa có nội dung chính sách trong cơ sở dữ liệu.');
        }

        $currentUser = (new User())->getActiveUser();

        return view('policies', [
            'policy' => $policy,
            'currentUser' => $currentUser,
            'notificationCount' => $currentUser && ($currentUser['role'] ?? '') === 'USER'
                ? (new Notification())->unreadCount((int)$currentUser['id'])
                : 0,
        ]);
    }
}
