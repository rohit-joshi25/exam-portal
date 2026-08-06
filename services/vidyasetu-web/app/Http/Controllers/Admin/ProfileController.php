<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\IdentityClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function __construct(
        private readonly IdentityClient $identity,
    ) {}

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
            'otpExpiresAt' => $this->otpExpiresAt($request->session()->get('admin_password_otp_expires_at')),
            'recentLogs' => collect(),
        ]);
    }

    public function sendPasswordOtp(Request $request): RedirectResponse
    {
        $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $result = $this->identity->post('/api/v1/admin/password/change/send', [
            'current_password' => $request->string('current_password')->toString(),
            'password' => $request->string('password')->toString(),
            'password_confirmation' => $request->string('password_confirmation')->toString(),
        ], $this->token($request));

        $this->throwIdentityErrors($result, 'password');

        if (! empty($result['body']['challenge_id'])) {
            $request->session()->put('admin_password_change_challenge_id', $result['body']['challenge_id']);
        }
        if (! empty($result['body']['expires_at'])) {
            $request->session()->put('admin_password_otp_expires_at', $result['body']['expires_at']);
        }

        return back()
            ->with('success', 'OTP sent to your email address.')
            ->with('open_password_modal', true)
            ->with('password_otp_step', 'verify');
    }

    public function resendPasswordOtp(Request $request): RedirectResponse
    {
        if (! $request->session()->has('admin_password_change_challenge_id')) {
            return back()->withErrors([
                'otp' => 'Please enter your new password before requesting an OTP.',
            ])->with('open_password_modal', true);
        }

        $result = $this->identity->post(
            '/api/v1/admin/password/change/resend',
            [],
            $this->token($request)
        );

        $this->throwIdentityErrors($result, 'otp');

        if (! empty($result['body']['challenge_id'])) {
            $request->session()->put('admin_password_change_challenge_id', $result['body']['challenge_id']);
        }
        if (! empty($result['body']['expires_at'])) {
            $request->session()->put('admin_password_otp_expires_at', $result['body']['expires_at']);
        }

        return back()
            ->with('success', 'A new OTP has been sent to your email address.')
            ->with('open_password_modal', true)
            ->with('password_otp_step', 'verify');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $request->validate([
            'otp' => ['required', 'digits:6'],
        ]);

        $challengeId = $request->session()->get('admin_password_change_challenge_id');
        if (! $challengeId) {
            throw ValidationException::withMessages([
                'otp' => 'Password change session expired. Please try again.',
            ]);
        }

        $result = $this->identity->post('/api/v1/admin/password/change/verify', [
            'challenge_id' => (string) $challengeId,
            'otp' => $request->string('otp')->toString(),
        ], $this->token($request));

        $this->throwIdentityErrors($result, 'otp');

        $request->session()->forget([
            'admin_password_change_challenge_id',
            'admin_password_otp_expires_at',
        ]);

        return redirect()
            ->route('admin.profile')
            ->with('success', 'Your password has been updated successfully.');
    }

    private function token(Request $request): string
    {
        return (string) $request->session()->get('admin_auth_token', '');
    }

    private function otpExpiresAt(mixed $value): ?\Carbon\Carbon
    {
        if ($value instanceof \Carbon\Carbon) {
            return $value;
        }
        if (is_string($value) && $value !== '') {
            try {
                return \Carbon\Carbon::parse($value);
            } catch (\Throwable) {
                return null;
            }
        }

        return null;
    }

    /**
     * @param  array{status:int,body:array<string,mixed>}  $result
     */
    private function throwIdentityErrors(array $result, string $fallbackField): void
    {
        $status = (int) ($result['status'] ?? 500);
        $body = is_array($result['body'] ?? null) ? $result['body'] : [];

        if ($status === 422 && is_array($body['errors'] ?? null)) {
            throw ValidationException::withMessages($body['errors']);
        }

        if ($status !== 200 || ($body['success'] ?? false) === false) {
            throw ValidationException::withMessages([
                $fallbackField => (string) ($body['message'] ?? 'Unable to complete password change.'),
            ]);
        }
    }
}
