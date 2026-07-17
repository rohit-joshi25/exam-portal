<?php

namespace App\Http\Controllers\Admin\Auth;

use App\Exceptions\IdentityServiceException;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Concerns\HandlesEmailOtpChallenge;
use App\Services\Auth\IdentityAuthClient;
use App\Services\Auth\LocalActorSyncService;
use App\Support\SecurityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{
    use HandlesEmailOtpChallenge;

    public function __construct(
        private readonly IdentityAuthClient $identity,
        private readonly LocalActorSyncService $localActors,
    ) {}

    public function showLoginForm()
    {
        return view('admin.auth.login');
    }

    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        try {
            $result = $this->identity->adminLogin(
                $request->string('email')->toString(),
                $request->string('password')->toString(),
            );
        } catch (IdentityServiceException $e) {
            return back()->withErrors([
                'email' => $this->identityUnavailableMessage(),
            ]);
        }

        if (($result['status'] ?? 500) === 401) {
            SecurityLogger::log('admin', null, 'login_failed', 'Admin login failed', ['email' => $request->email]);

            return back()->withErrors([
                'email' => $result['body']['message'] ?? 'The provided credentials do not match our records.',
            ]);
        }

        if ($message = $this->emailOtpStartError($result)) {
            return back()->withErrors(['email' => $message]);
        }

        $this->storeEmailOtpChallenge(
            $result,
            'admin_auth_challenge_id',
            'admin_otp_email',
            $request->string('email')->toString(),
        );

        SecurityLogger::log('admin', null, 'otp_sent', 'Admin OTP challenge created');

        return redirect()->route('admin.otp.verify.form');
    }

    public function logout(Request $request)
    {
        $adminId = auth()->guard('admin')->id();

        $this->identity->adminLogout($request->session()->get('admin_auth_token'));

        Auth::guard('admin')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        SecurityLogger::log('admin', $adminId, 'logout', 'Admin logged out');

        return redirect()->route('admin.login');
    }

    public function otpForm()
    {
        if (! session()->has('admin_auth_challenge_id')) {
            return redirect()->route('admin.login');
        }

        return view('admin.auth.otp-verify');
    }

    public function sendOtp(Request $request)
    {
        $request->validate(['email' => 'required|email']);

        try {
            $result = $this->identity->adminSendOtp($request->string('email')->toString());
        } catch (IdentityServiceException $e) {
            if ($request->expectsJson()) {
                return response()->json(['status' => false, 'message' => $this->identityUnavailableMessage()], 503);
            }

            return back()->withErrors(['email' => $this->identityUnavailableMessage()]);
        }

        $this->storeEmailOtpChallenge(
            $result,
            'admin_auth_challenge_id',
            'admin_otp_email',
            $request->string('email')->toString(),
        );

        if ($request->expectsJson()) {
            return response()->json([
                'status' => true,
                'message' => $result['body']['message'] ?? 'OTP sent successfully',
                'redirect' => route('admin.otp.verify.form'),
                'debug_otp' => app()->environment('local') ? ($result['body']['debug_otp'] ?? null) : null,
            ]);
        }

        return redirect()->route('admin.otp.verify.form');
    }

    public function verifyOtp(Request $request)
    {
        $request->validate(['otp' => 'required|digits:6']);

        $challengeId = session('admin_auth_challenge_id');
        if (! $challengeId) {
            if ($request->expectsJson()) {
                return response()->json(['status' => false, 'message' => 'Session expired.'], 401);
            }

            return redirect()->route('admin.login');
        }

        try {
            $result = $this->identity->adminVerifyOtp($challengeId, $request->string('otp')->toString());
        } catch (IdentityServiceException $e) {
            if ($request->expectsJson()) {
                return response()->json(['status' => false, 'message' => 'Login service unavailable.'], 503);
            }

            return back()->withErrors(['otp' => 'Login service is temporarily unavailable.']);
        }

        if (! ($result['success'] ?? false)) {
            if ($request->expectsJson()) {
                return response()->json(['status' => false, 'message' => $result['message'] ?? 'Invalid OTP.'], 400);
            }

            return back()->withErrors(['otp' => $result['message'] ?? 'Invalid OTP.']);
        }

        $adminId = (int) ($result['user']['id'] ?? 0);
        if ($adminId <= 0) {
            return back()->withErrors(['otp' => 'Login service returned an invalid response.']);
        }

        $admin = $this->localActors->syncAdmin($adminId, $result['user'] ?? []);
        if ($admin === null) {
            if ($request->expectsJson()) {
                return response()->json([
                    'status' => false,
                    'message' => 'Admin account missing locally (identity id '.$adminId.').',
                ], 404);
            }

            return back()->withErrors([
                'otp' => 'Admin account missing locally. Identity returned id '.$adminId.'.',
            ]);
        }

        Auth::guard('admin')->login($admin);
        $request->session()->regenerate();
        $request->session()->put('admin_auth_token', $result['token'] ?? null);
        $request->session()->put('admin_refresh_token', $result['refresh_token'] ?? null);
        $request->session()->forget(['admin_auth_challenge_id', 'admin_otp_email']);

        SecurityLogger::log('admin', $admin->id, 'otp_login_success', 'Admin logged in using OTP');

        if ($request->expectsJson()) {
            return response()->json([
                'status' => true,
                'message' => 'Login successful',
                'redirect' => route('admin.dashboard'),
            ]);
        }

        return redirect()->route('admin.dashboard');
    }

    public function sendMobileOtp(Request $request)
    {
        $request->validate(['mobile' => 'required|digits:10']);

        try {
            $result = $this->identity->adminSendMobileOtp($request->string('mobile')->toString());
        } catch (IdentityServiceException $e) {
            return response()->json(['status' => false, 'message' => 'Login service unavailable.'], 503);
        }

        return response()->json($result['body'], $result['status']);
    }

    public function verifyMobileOtp(Request $request)
    {
        $request->validate([
            'mobile' => 'required|digits:10',
            'otp' => 'required|digits:6',
        ]);

        try {
            $result = $this->identity->adminVerifyMobileOtp(
                $request->string('mobile')->toString(),
                $request->string('otp')->toString(),
            );
        } catch (IdentityServiceException $e) {
            return response()->json(['status' => false, 'message' => 'Login service unavailable.'], 503);
        }

        if (! ($result['success'] ?? false)) {
            return response()->json([
                'status' => false,
                'message' => $result['message'] ?? 'Invalid OTP.',
            ], 400);
        }

        $adminId = (int) ($result['user']['id'] ?? 0);
        $admin = $this->localActors->syncAdmin($adminId, $result['user'] ?? []);
        if ($admin === null) {
            return response()->json([
                'status' => false,
                'message' => 'Admin account missing locally (id '.$adminId.').',
            ], 404);
        }

        Auth::guard('admin')->login($admin);
        $request->session()->regenerate();
        $request->session()->put('admin_auth_token', $result['token'] ?? null);
        $request->session()->put('admin_refresh_token', $result['refresh_token'] ?? null);

        return response()->json([
            'status' => true,
            'message' => 'Login success',
            'redirect' => route('admin.dashboard'),
        ]);
    }
}
