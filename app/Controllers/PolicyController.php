<?php

namespace App\Controllers;

use App\Controller;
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

        return view('policies', [
            'policy' => $policy,
            'currentUser' => (new User())->getActiveUser(),
        ]);
    }
}
