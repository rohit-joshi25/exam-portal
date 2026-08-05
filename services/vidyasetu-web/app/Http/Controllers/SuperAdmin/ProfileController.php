<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function show(Request $request): View
    {
        $user = superadmin_user();

        return view('superadmin.profile', [
            'superAdmin' => $user,
            'recentLogs' => collect(),
            'otpExpiresAt' => null,
        ]);
    }

    public function sendPasswordOtp(Request $request): RedirectResponse
    {
        return back()->with('error', 'Password change via OTP is not wired on vidyasetu-web yet.');
    }

    public function resendPasswordOtp(Request $request): RedirectResponse
    {
        return back()->with('error', 'Password change via OTP is not wired on vidyasetu-web yet.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        return back()->with('error', 'Password change via OTP is not wired on vidyasetu-web yet.');
    }
}
