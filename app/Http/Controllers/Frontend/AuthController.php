<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function login(): View
    {
        return view('auth.login');
    }

    public function passwordChange(): View
    {
        return view('auth.password-change');
    }

    public function logoutConfirm(): View
    {
        return view('auth.logout-confirm', [
            'pageTitle' => 'Sign Out',
        ]);
    }
}
