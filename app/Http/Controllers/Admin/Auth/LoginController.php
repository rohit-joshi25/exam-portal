<?php

namespace App\Http\Controllers\Admin\Auth;

use App\Exceptions\IdentityServiceException;
use App\Exceptions\SchoolServiceException;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Concerns\HandlesEmailOtpChallenge;
use App\Services\Auth\IdentityAuthClient;
use App\Services\Auth\LocalActorSyncService;
use App\Services\School\SchoolServiceClient;
use App\Support\SecurityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{
    use HandlesEmailOtpChallenge;

    public function __construct(
        private readonly IdentityAuthClient $identity,
        private readonly LocalActorSyncService $localActors,
        private readonly SchoolServiceClient $schools,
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

        $userPayload = $this->enrichAdminUserWithSchool(
            $result['user'] ?? [],
            $result['token'] ?? null,
            $result['refresh_token'] ?? null,
        );

        $admin = $this->localActors->syncAdmin($adminId, $userPayload);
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
        $userPayload = $this->enrichAdminUserWithSchool(
            $result['user'] ?? [],
            $result['token'] ?? null,
            $result['refresh_token'] ?? null,
        );
        $admin = $this->localActors->syncAdmin($adminId, $userPayload);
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

    /**
     * Pull school profile from school-service so local sync stores the real school name.
     *
     * @param  array<string, mixed>  $user
     * @return array<string, mixed>
     */
    private function enrichAdminUserWithSchool(array $user, ?string $token, ?string $refreshToken): array
    {
        $schoolId = isset($user['school_id']) ? (int) $user['school_id'] : 0;

        // Prefer internal key first — admin JWT is currently 401 against school-service on server.
        if ($schoolId > 0) {
            try {
                $schoolResult = $this->schools->internalGetSchoolProfile($schoolId);
                $school = $schoolResult['body']['school'] ?? null;
                if (
                    ($schoolResult['status'] ?? 500) === 200
                    && ($schoolResult['body']['success'] ?? false)
                    && is_array($school)
                    && ! empty($school['name'])
                ) {
                    $user['school'] = $school;

                    return $user;
                }
            } catch (SchoolServiceException $e) {
                \Illuminate\Support\Facades\Log::warning('Admin login school profile (internal) unavailable', [
                    'school_id' => $schoolId,
                    'message' => $e->getMessage(),
                ]);
            }
        }

        if ($token !== null && $token !== '') {
            try {
                $schoolResult = $this->schools->adminGetSchoolProfile($token, $refreshToken);
                if (($schoolResult['status'] ?? 500) === 200 && ($schoolResult['body']['success'] ?? false)) {
                    $school = $schoolResult['body']['school'] ?? null;
                    if (is_array($school)) {
                        $user['school'] = $school;
                        if ($schoolId <= 0 && isset($school['id'])) {
                            $user['school_id'] = (int) $school['id'];
                        }

                        return $user;
                    }
                }

                \Illuminate\Support\Facades\Log::warning('Admin login school profile (JWT) failed', [
                    'status' => $schoolResult['status'] ?? null,
                    'body' => $schoolResult['body'] ?? null,
                ]);
            } catch (SchoolServiceException $e) {
                \Illuminate\Support\Facades\Log::warning('Admin login school profile (JWT) unavailable', [
                    'message' => $e->getMessage(),
                ]);
            }
        }

        return $user;
    }
}
