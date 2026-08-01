<?php

namespace App\Http\Controllers;

use App\Services\IdentityClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class AuthController extends Controller
{
    public function __construct(
        private readonly IdentityClient $identity,
    ) {}

    public function showStudentLogin(): View
    {
        return view('auth.student-login');
    }

    public function showAdminLogin(): View
    {
        return view('auth.admin-login');
    }

    public function showSuperAdminLogin(): View
    {
        return view('auth.superadmin-login');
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

    public function adminLogin(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        return $this->attemptLogin(
            $request,
            'admin',
            '/api/v1/admin/login',
            $validated,
            'admin.dashboard'
        );
    }

    public function superAdminLogin(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        return $this->attemptLogin(
            $request,
            'superadmin',
            '/api/v1/superadmin/login',
            $validated,
            'superadmin.dashboard'
        );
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
        $request->session()->put($portal.'_user', $result['body']['user'] ?? $result['body']['admin'] ?? $result['body']['superadmin'] ?? []);

        return redirect()->route($dashboardRoute);
    }
}
