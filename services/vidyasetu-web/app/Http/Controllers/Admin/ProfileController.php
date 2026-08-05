<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function show(Request $request): View
    {
        $raw = $request->session()->get('admin_user', []);
        if (! is_array($raw)) {
            $raw = [];
        }

        $school = is_array($raw['school'] ?? null) ? $raw['school'] : [
            'name' => $raw['school_name'] ?? 'School',
        ];

        $admin = web_object(array_merge([
            'name' => $raw['name'] ?? 'Admin',
            'email' => $raw['email'] ?? '',
            'role' => $raw['role'] ?? 'school_admin',
            'status' => $raw['status'] ?? 'active',
            'created_at' => $raw['created_at'] ?? null,
        ], $raw, [
            'school' => web_object($school),
        ]));

        return view('admin.profile', [
            'admin' => $admin,
            'otpExpiresAt' => null,
            'recentLogs' => collect(),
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
