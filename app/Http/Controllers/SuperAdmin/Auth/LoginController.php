<?php

namespace App\Http\Controllers\SuperAdmin\Auth;

use App\Exceptions\IdentityServiceException;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Concerns\HandlesEmailOtpChallenge;
use App\Models\SuperAdmin;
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
        return view('superadmin.auth.login');
    }

    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        try {
            $result = $this->identity->superAdminLogin(
                $request->string('email')->toString(),
                $request->string('password')->toString(),
            );
        } catch (IdentityServiceException $e) {
            return back()->withErrors([
                'email' => $this->identityUnavailableMessage(),
            ])->withInput();
        }

        if (($result['status'] ?? 500) === 401) {
            SecurityLogger::log('superadmin', null, 'login_failed', 'Invalid password login attempt', ['email' => $request->email]);

            return back()->withErrors([
                'email' => $result['body']['message'] ?? 'The provided credentials do not match our records.',
            ])->withInput();
        }

        if ($message = $this->emailOtpStartError($result)) {
            return back()->withErrors(['email' => $message])->withInput();
        }

        $this->storeEmailOtpChallenge(
            $result,
            'superadmin_auth_challenge_id',
            'superadmin_otp_email',
            $request->string('email')->toString(),
        );

        SecurityLogger::log('superadmin', null, 'otp_sent', 'Super admin OTP challenge created');

        return redirect()->route('superadmin.otp.verify.form');
    }

    public function logout(Request $request)
    {
        $adminId = Auth::guard('superadmin')->id();

        $this->identity->superAdminLogout($request->session()->get('superadmin_auth_token'));

        SecurityLogger::log('superadmin', $adminId, 'logout', 'Super admin logged out');

        Auth::guard('superadmin')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('superadmin.login');
    }

    public function showOtpForm()
    {
        return view('superadmin.auth.otp-email');
    }

    public function sendOtp(Request $request)
    {
        $request->validate(['email' => 'required|email']);

        try {
            $result = $this->identity->superAdminSendOtp($request->string('email')->toString());
        } catch (IdentityServiceException $e) {
            if ($request->expectsJson()) {
                return response()->json(['status' => false, 'message' => $this->identityUnavailableMessage()], 503);
            }

            return back()->withErrors(['email' => $this->identityUnavailableMessage()]);
        }

        $this->storeEmailOtpChallenge(
            $result,
            'superadmin_auth_challenge_id',
            'superadmin_otp_email',
            $request->string('email')->toString(),
        );

        if ($request->expectsJson()) {
            return response()->json([
                'status' => true,
                'message' => $result['body']['message'] ?? 'OTP sent successfully',
                'redirect' => route('superadmin.otp.verify.form'),
                'debug_otp' => app()->environment('local') ? ($result['body']['debug_otp'] ?? null) : null,
            ]);
        }

        return redirect()->route('superadmin.otp.verify.form');
    }

    public function showVerifyOtpForm()
    {
        if (! session()->has('superadmin_auth_challenge_id')) {
            return redirect()->route('superadmin.login');
        }

        return view('superadmin.auth.otp-verify');
    }

    public function verifyOtp(Request $request)
    {
        $request->validate(['otp' => 'required|digits:6']);

        $challengeId = session('superadmin_auth_challenge_id');
        if (! $challengeId) {
            if ($request->expectsJson()) {
                return response()->json(['status' => false, 'message' => 'Session expired.'], 401);
            }

            return redirect()->route('superadmin.otp.form');
        }

        try {
            $result = $this->identity->superAdminVerifyOtp($challengeId, $request->string('otp')->toString());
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

        $admin = $this->localActors->syncSuperAdmin($adminId, $result['user'] ?? []);
        if ($admin === null) {
            if ($request->expectsJson()) {
                return response()->json([
                    'status' => false,
                    'message' => 'SuperAdmin account is not available in the local database (id mismatch with identity service).',
                ], 404);
            }

            return back()->withErrors([
                'otp' => 'SuperAdmin account missing locally. Identity returned id '.$adminId.' which is not in this database.',
            ]);
        }

        auth()->guard('superadmin')->login($admin);
        $request->session()->regenerate();
        $request->session()->put('superadmin_auth_token', $result['token'] ?? null);
        $request->session()->put('superadmin_refresh_token', $result['refresh_token'] ?? null);
        $request->session()->forget(['superadmin_auth_challenge_id', 'superadmin_otp_email']);

        SecurityLogger::log('superadmin', $admin->id, 'otp_login_success', 'Super admin logged in using OTP');

        $redirect = $this->redirectPathFor($admin);

        if ($request->expectsJson()) {
            return response()->json([
                'status' => true,
                'message' => 'Login successful',
                'redirect' => $redirect,
            ]);
        }

        return redirect()->to($redirect);
    }

    public function sendMobileOtp(Request $request)
    {
        $request->validate(['mobile' => 'required|digits:10']);

        try {
            $result = $this->identity->superAdminSendMobileOtp($request->string('mobile')->toString());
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
            $result = $this->identity->superAdminVerifyMobileOtp(
                $request->string('mobile')->toString(),
                $request->string('otp')->toString(),
            );
        } catch (IdentityServiceException $e) {
            return response()->json(['status' => false, 'message' => 'Login service unavailable.'], 503);
        }

        if (! ($result['success'] ?? false)) {
            return response()->json([
                'status' => false,
                'is_active' => false,
                'message' => $result['message'] ?? 'Invalid OTP.',
            ], 400);
        }

        $adminId = (int) ($result['user']['id'] ?? 0);
        $admin = $this->localActors->syncSuperAdmin($adminId, $result['user'] ?? []);
        if ($admin === null) {
            return response()->json([
                'status' => false,
                'is_active' => false,
                'message' => 'SuperAdmin account missing locally (id '.$adminId.').',
            ], 404);
        }
        auth()->guard('superadmin')->login($admin);
        $request->session()->regenerate();
        $request->session()->put('superadmin_auth_token', $result['token'] ?? null);
        $request->session()->put('superadmin_refresh_token', $result['refresh_token'] ?? null);

        return response()->json([
            'status' => true,
            'is_active' => true,
            'message' => 'Login success',
            'redirect' => $this->redirectPathFor($admin),
        ]);
    }

    private function redirectPathFor(SuperAdmin $admin): string
    {
        if ($admin->canAccessSection('dashboard')) {
            return route('superadmin.dashboard');
        }

        if ($admin->canAccessSection('live_monitoring') || $admin->canAccessSection('exams')) {
            return route('superadmin.exams.index');
        }

        if ($admin->canAccessSection('schools')) {
            return route('superadmin.schools.index');
        }

        if ($admin->canAccessSection('admins')) {
            return route('superadmin.admins.index');
        }

        if ($admin->canAccessSection('sub_superadmins')) {
            return route('superadmin.sub-superadmins.index');
        }

        if ($admin->canAccessSection('roles_permissions')) {
            return route('superadmin.roles-permissions.index');
        }

        if ($admin->canAccessSection('students')) {
            return route('superadmin.students.index');
        }

        if ($admin->canAccessSection('reports')) {
            return route('superadmin.reports.analytics');
        }

        if ($admin->canAccessSection('logs')) {
            return route('superadmin.security.logs');
        }

        if ($admin->canAccessSection('settings')) {
            return route('superadmin.settings.system');
        }

        return route('superadmin.profile');
    }
}
