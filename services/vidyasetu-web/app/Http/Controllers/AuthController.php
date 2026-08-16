<?php

namespace App\Http\Controllers;

use App\Services\BffClient;
use App\Services\IdentityClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class AuthController extends Controller
{
    public function __construct(
        private readonly IdentityClient $identity,
        private readonly BffClient $bff,
    ) {}

    public function showStudentLogin(): View
    {
        return view('auth.student-login');
    }

    public function showAdminLogin(): View
    {
        return view('admin.auth.login');
    }

    public function showSuperAdminLogin(): View
    {
        return view('superadmin.auth.login');
    }

    public function studentLogin(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        return $this->attemptLogin(
            $request,
            'student',
            '/api/v1/student/login',
            $validated,
            'student.dashboard'
        );
    }

    public function studentSendOtp(Request $request)
    {
        $validated = $request->validate([
            'phone' => ['required', 'string'],
        ]);

        try {
            $result = $this->identity->post('/api/v1/student/otp/send', $validated);
        } catch (RuntimeException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 503);
        }

        return response()->json($result['body'] ?? [], $result['status'] ?? 500);
    }

    public function studentVerifyOtp(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'phone' => ['required', 'string'],
            'otp' => ['required', 'string'],
        ]);

        return $this->attemptLogin(
            $request,
            'student',
            '/api/v1/student/otp/verify',
            $validated,
            'student.dashboard'
        );
    }

    /**
     * Password login starts an email OTP challenge (identity), then verify form.
     */
    public function adminLogin(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        try {
            $result = $this->identity->post('/api/v1/admin/login', $validated);
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        if (($result['status'] ?? 500) === 401) {
            return back()->withInput()->with(
                'error',
                $result['body']['message'] ?? 'The provided credentials do not match our records.'
            );
        }

        if ($error = $this->otpStartError($result)) {
            return back()->withInput()->with('error', $error);
        }

        $this->storeOtpChallenge('admin', $result, $validated['email']);

        return redirect()->route('admin.otp.verify.form');
    }

    public function showAdminOtpForm(): View
    {
        return view('admin.auth.login');
    }

    public function showAdminVerifyOtpForm(): View|RedirectResponse
    {
        if (! session()->has('admin_auth_challenge_id')) {
            return redirect()->route('admin.login');
        }

        return view('admin.auth.otp-verify');
    }

    public function adminSendOtp(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate(['email' => ['required', 'email']]);

        try {
            $result = $this->identity->post('/api/v1/admin/otp/send', $validated);
        } catch (RuntimeException $e) {
            if ($request->expectsJson()) {
                return response()->json(['status' => false, 'message' => $e->getMessage()], 503);
            }

            return back()->with('error', $e->getMessage());
        }

        $this->storeOtpChallenge('admin', $result, $validated['email']);

        if ($request->expectsJson()) {
            return response()->json([
                'status' => true,
                'message' => $result['body']['message'] ?? 'OTP sent successfully',
                'redirect' => route('admin.otp.verify.form'),
            ]);
        }

        return redirect()->route('admin.otp.verify.form');
    }

    public function adminVerifyOtp(Request $request): JsonResponse|RedirectResponse
    {
        $request->validate(['otp' => ['required', 'digits:6']]);

        $challengeId = session('admin_auth_challenge_id');
        if (! $challengeId) {
            if ($request->expectsJson()) {
                return response()->json(['status' => false, 'message' => 'Session expired.'], 401);
            }

            return redirect()->route('admin.login');
        }

        try {
            $result = $this->identity->post('/api/v1/admin/otp/verify', [
                'challenge_id' => $challengeId,
                'otp' => $request->string('otp')->toString(),
            ]);
        } catch (RuntimeException $e) {
            if ($request->expectsJson()) {
                return response()->json(['status' => false, 'message' => $e->getMessage()], 503);
            }

            return back()->with('error', $e->getMessage());
        }

        return $this->completePortalLogin($request, 'admin', $result, 'admin.dashboard');
    }

    public function adminSendMobileOtp(Request $request): JsonResponse
    {
        $validated = $request->validate(['mobile' => ['required', 'digits:10']]);

        try {
            $result = $this->identity->post('/api/v1/admin/otp/mobile/send', $validated);
        } catch (RuntimeException $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage()], 503);
        }

        $body = $result['body'] ?? [];

        return response()->json(array_merge($body, [
            'status' => (bool) ($body['success'] ?? (($result['status'] ?? 500) < 400)),
            'message' => $body['message'] ?? 'OTP sent.',
        ]), $result['status'] ?? 500);
    }

    public function adminVerifyMobileOtp(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'mobile' => ['required', 'digits:10'],
            'otp' => ['required', 'digits:6'],
        ]);

        try {
            $result = $this->identity->post('/api/v1/admin/otp/mobile/verify', $validated);
        } catch (RuntimeException $e) {
            return response()->json(['status' => false, 'is_active' => false, 'message' => $e->getMessage()], 503);
        }

        $completed = $this->completePortalLogin($request, 'admin', $result, 'admin.dashboard', json: true);

        return $completed instanceof JsonResponse
            ? $completed
            : response()->json(['status' => false, 'message' => 'Login failed.'], 400);
    }

    /**
     * Password login starts an email OTP challenge (identity), then verify form.
     */
    public function superAdminLogin(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        try {
            $result = $this->identity->post('/api/v1/superadmin/login', $validated);
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        if (($result['status'] ?? 500) === 401) {
            return back()->withInput()->with(
                'error',
                $result['body']['message'] ?? 'The provided credentials do not match our records.'
            );
        }

        if ($error = $this->otpStartError($result)) {
            return back()->withInput()->with('error', $error);
        }

        $this->storeOtpChallenge('superadmin', $result, $validated['email']);

        return redirect()->route('superadmin.otp.verify.form');
    }

    public function showSuperAdminOtpForm(): View|RedirectResponse
    {
        return view('superadmin.auth.otp-email');
    }

    public function showSuperAdminVerifyOtpForm(): View|RedirectResponse
    {
        if (! session()->has('superadmin_auth_challenge_id')) {
            return redirect()->route('superadmin.login');
        }

        return view('superadmin.auth.otp-verify');
    }

    public function superAdminSendOtp(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate(['email' => ['required', 'email']]);

        try {
            $result = $this->identity->post('/api/v1/superadmin/otp/send', $validated);
        } catch (RuntimeException $e) {
            if ($request->expectsJson()) {
                return response()->json(['status' => false, 'message' => $e->getMessage()], 503);
            }

            return back()->with('error', $e->getMessage());
        }

        $this->storeOtpChallenge('superadmin', $result, $validated['email']);

        if ($request->expectsJson()) {
            return response()->json([
                'status' => true,
                'message' => $result['body']['message'] ?? 'OTP sent successfully',
                'redirect' => route('superadmin.otp.verify.form'),
            ]);
        }

        return redirect()->route('superadmin.otp.verify.form');
    }

    public function superAdminVerifyOtp(Request $request): JsonResponse|RedirectResponse
    {
        $request->validate(['otp' => ['required', 'digits:6']]);

        $challengeId = session('superadmin_auth_challenge_id');
        if (! $challengeId) {
            if ($request->expectsJson()) {
                return response()->json(['status' => false, 'message' => 'Session expired.'], 401);
            }

            return redirect()->route('superadmin.otp.form');
        }

        try {
            $result = $this->identity->post('/api/v1/superadmin/otp/verify', [
                'challenge_id' => $challengeId,
                'otp' => $request->string('otp')->toString(),
            ]);
        } catch (RuntimeException $e) {
            if ($request->expectsJson()) {
                return response()->json(['status' => false, 'message' => $e->getMessage()], 503);
            }

            return back()->with('error', $e->getMessage());
        }

        return $this->completePortalLogin($request, 'superadmin', $result, 'superadmin.dashboard');
    }

    public function superAdminSendMobileOtp(Request $request): JsonResponse
    {
        $validated = $request->validate(['mobile' => ['required', 'digits:10']]);

        try {
            $result = $this->identity->post('/api/v1/superadmin/otp/mobile/send', $validated);
        } catch (RuntimeException $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage()], 503);
        }

        $body = $result['body'] ?? [];

        return response()->json(array_merge($body, [
            'status' => (bool) ($body['success'] ?? (($result['status'] ?? 500) < 400)),
            'message' => $body['message'] ?? 'OTP sent.',
        ]), $result['status'] ?? 500);
    }

    public function superAdminVerifyMobileOtp(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'mobile' => ['required', 'digits:10'],
            'otp' => ['required', 'digits:6'],
        ]);

        try {
            $result = $this->identity->post('/api/v1/superadmin/otp/mobile/verify', $validated);
        } catch (RuntimeException $e) {
            return response()->json(['status' => false, 'is_active' => false, 'message' => $e->getMessage()], 503);
        }

        $completed = $this->completePortalLogin($request, 'superadmin', $result, 'superadmin.dashboard', json: true);

        return $completed instanceof JsonResponse
            ? $completed
            : response()->json(['status' => false, 'message' => 'Login failed.'], 400);
    }

    public function studentLogout(Request $request): RedirectResponse
    {
        return $this->logout($request, 'student');
    }

    public function adminLogout(Request $request): RedirectResponse
    {
        return $this->logout($request, 'admin');
    }

    public function superAdminLogout(Request $request): RedirectResponse
    {
        return $this->logout($request, 'superadmin');
    }

    public function logout(Request $request, string $portal): RedirectResponse
    {
        $request->session()->forget([
            $portal.'_auth_token',
            $portal.'_refresh_token',
            $portal.'_user',
            $portal.'_auth_challenge_id',
            $portal.'_otp_email',
            'admin_auth_challenge_id',
            'admin_otp_email',
            'superadmin_auth_challenge_id',
            'superadmin_otp_email',
            'student_must_change_password',
            'student_password_change_challenge_id',
            'student_password_otp_expires_at',
        ]);

        return redirect()->route($portal.'.login')->with('success', 'Logged out.');
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function attemptLogin(
        Request $request,
        string $portal,
        string $path,
        array $payload,
        string $dashboardRoute,
    ): RedirectResponse {
        try {
            $result = $this->identity->post($path, $payload);
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        if (($result['status'] ?? 500) !== 200 || ! ($result['body']['success'] ?? false)) {
            return back()->withInput()->with(
                'error',
                $result['body']['message'] ?? 'Login failed.'
            );
        }

        $token = (string) ($result['body']['token'] ?? '');
        if ($token === '') {
            return back()->withInput()->with('error', 'Identity did not return a token.');
        }

        $request->session()->put($portal.'_auth_token', $token);
        $request->session()->put($portal.'_refresh_token', (string) ($result['body']['refresh_token'] ?? ''));
        $user = $result['body']['user'] ?? $result['body']['admin'] ?? $result['body']['superadmin'] ?? [];
        $request->session()->put($portal.'_user', $user);
        $this->hydrateStudentProfile($request, $portal, $token, is_array($user) ? $user : []);

        if ($portal === 'student' && is_array($user) && ! empty($user['must_change_password'])) {
            $request->session()->put('student_must_change_password', true);

            return redirect()->route('student.password.force');
        }

        return redirect()->route($dashboardRoute);
    }

    /**
     * @param  array{status:int,body:array<string,mixed>}  $result
     */
    private function storeOtpChallenge(string $portal, array $result, string $email): void
    {
        if (! empty($result['body']['challenge_id'])) {
            session([
                $portal.'_auth_challenge_id' => $result['body']['challenge_id'],
                $portal.'_otp_email' => $email,
            ]);
        }
    }

    /**
     * @param  array{status:int,body:array<string,mixed>}  $result
     */
    private function otpStartError(array $result): ?string
    {
        if (($result['status'] ?? 500) === 401) {
            return null;
        }

        if (! ($result['body']['success'] ?? false)) {
            return 'Unable to start login verification. Please try again.';
        }

        if (empty($result['body']['challenge_id'])) {
            return 'Please wait a moment before requesting another OTP, then try again.';
        }

        return null;
    }

    /**
     * @param  array{status:int,body:array<string,mixed>}  $result
     */
    private function completePortalLogin(
        Request $request,
        string $portal,
        array $result,
        string $dashboardRoute,
        bool $json = false,
    ): JsonResponse|RedirectResponse {
        $body = $result['body'] ?? [];
        $ok = (($result['status'] ?? 500) === 200) && ($body['success'] ?? false);
        $token = (string) ($body['token'] ?? '');

        if (! $ok || $token === '') {
            $message = $body['message'] ?? 'Invalid OTP.';
            if ($json || $request->expectsJson()) {
                return response()->json([
                    'status' => false,
                    'is_active' => false,
                    'message' => $message,
                ], (int) ($result['status'] ?? 400));
            }

            return back()->with('error', $message);
        }

        $request->session()->regenerate();
        $request->session()->put($portal.'_auth_token', $token);
        $request->session()->put($portal.'_refresh_token', (string) ($body['refresh_token'] ?? ''));
        $request->session()->put($portal.'_user', $body['user'] ?? $body['admin'] ?? []);
        $this->hydrateStudentProfile($request, $portal, $token, is_array($body['user'] ?? null) ? $body['user'] : []);
        $request->session()->forget([
            $portal.'_auth_challenge_id',
            $portal.'_otp_email',
        ]);

        $redirect = route($dashboardRoute);

        if ($json || $request->expectsJson()) {
            return response()->json([
                'status' => true,
                'is_active' => true,
                'message' => 'Login successful',
                'redirect' => $redirect,
            ]);
        }

        return redirect()->to($redirect);
    }

    /**
     * Identity login only returns id/name/email. Merge student-service profile into session.
     *
     * @param  array<string, mixed>  $identityUser
     */
    private function hydrateStudentProfile(Request $request, string $portal, string $token, array $identityUser): void
    {
        if ($portal !== 'student' || $token === '') {
            return;
        }

        try {
            $result = $this->bff->get('student', '/api/v1/profile', $token);
        } catch (\Throwable) {
            return;
        }

        $body = is_array($result['body'] ?? null) ? $result['body'] : [];
        $profile = $body['profile'] ?? $body['student'] ?? $body['user'] ?? null;
        if (($result['status'] ?? 500) !== 200 || ! is_array($profile)) {
            return;
        }

        $request->session()->put('student_user', array_merge($identityUser, $profile));
    }
}
