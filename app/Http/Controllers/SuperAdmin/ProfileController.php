<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Exceptions\IdentityServiceException;
use App\Http\Controllers\Controller;
use App\Models\SecurityLog;
use App\Services\Auth\IdentityAuthClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class ProfileController extends Controller
{
    public function __construct(
        private readonly IdentityAuthClient $identity,
    ) {}

    public function show()
    {
        $superAdmin = Auth::guard('superadmin')->user();

        $recentLogs = SecurityLog::where('guard', 'superadmin')
            ->where('user_id', $superAdmin->id)
            ->latest()
            ->take(8)
            ->get();

        return view('superadmin.profile', [
            'superAdmin' => $superAdmin,
            'recentLogs' => $recentLogs,
            'otpExpiresAt' => null,
        ]);
    }

    public function sendPasswordOtp(Request $request)
    {
        $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        try {
            $result = $this->identity->superAdminSendPasswordChange(
                $request->session()->get('superadmin_auth_token'),
                $request->session()->get('superadmin_refresh_token'),
                $request->string('current_password')->toString(),
                $request->string('password')->toString(),
                $request->string('password_confirmation')->toString(),
            );
        } catch (IdentityServiceException $e) {
            throw ValidationException::withMessages([
                'current_password' => 'Password service is temporarily unavailable. Please try again later.',
            ]);
        }

        $this->syncRefreshedTokens($request, $result);
        $this->throwIfValidationErrors($result);

        if (($result['status'] ?? 500) !== 200 || ! ($result['body']['success'] ?? false)) {
            throw ValidationException::withMessages([
                'password' => $result['body']['message'] ?? 'Unable to start password change.',
            ]);
        }

        if (! empty($result['body']['challenge_id'])) {
            $request->session()->put('superadmin_password_change_challenge_id', $result['body']['challenge_id']);
        }

        return redirect()
            ->route('superadmin.profile', ['otp' => 1])
            ->with('success', 'OTP sent to your email address.')
            ->with('open_password_modal', true)
            ->with('password_otp_step', 'verify');
    }

    public function resendPasswordOtp(Request $request)
    {
        if (! $request->session()->has('superadmin_password_change_challenge_id')) {
            return back()->withErrors([
                'otp' => 'Please enter your new password before requesting an OTP.',
            ]);
        }

        try {
            $result = $this->identity->superAdminResendPasswordChange(
                $request->session()->get('superadmin_auth_token'),
                $request->session()->get('superadmin_refresh_token'),
            );
        } catch (IdentityServiceException $e) {
            return back()->withErrors([
                'otp' => 'Password service is temporarily unavailable. Please try again later.',
            ]);
        }

        $this->syncRefreshedTokens($request, $result);
        $this->throwIfValidationErrors($result);

        if (! empty($result['body']['challenge_id'])) {
            $request->session()->put('superadmin_password_change_challenge_id', $result['body']['challenge_id']);
        }

        return redirect()
            ->route('superadmin.profile', ['otp' => 1])
            ->with('success', 'A new OTP has been sent to your email address.')
            ->with('open_password_modal', true)
            ->with('password_otp_step', 'verify');
    }

    public function updatePassword(Request $request)
    {
        $request->validate([
            'otp' => ['required', 'digits:6'],
        ]);

        $challengeId = $request->session()->get('superadmin_password_change_challenge_id');
        if (! $challengeId) {
            throw ValidationException::withMessages([
                'otp' => 'Password change session expired. Please try again.',
            ]);
        }

        try {
            $result = $this->identity->superAdminVerifyPasswordChange(
                $request->session()->get('superadmin_auth_token'),
                $request->session()->get('superadmin_refresh_token'),
                (string) $challengeId,
                $request->string('otp')->toString(),
            );
        } catch (IdentityServiceException $e) {
            throw ValidationException::withMessages([
                'otp' => 'Password service is temporarily unavailable. Please try again later.',
            ]);
        }

        $this->syncRefreshedTokens($request, $result);
        $this->throwIfValidationErrors($result);

        if (($result['status'] ?? 500) !== 200 || ! ($result['body']['success'] ?? false)) {
            throw ValidationException::withMessages([
                'otp' => $result['body']['message'] ?? 'Invalid OTP. Please try again.',
            ]);
        }

        $request->session()->forget('superadmin_password_change_challenge_id');

        return redirect()
            ->route('superadmin.profile')
            ->with('success', 'Your password has been updated successfully.');
    }

    /**
     * @param  array{status:int,body:array<string,mixed>}  $result
     */
    private function throwIfValidationErrors(array $result): void
    {
        if (($result['status'] ?? 0) !== 422) {
            return;
        }

        $errors = $result['body']['errors'] ?? [];
        if (is_array($errors) && $errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    /**
     * @param array{refreshed_token?:string,refreshed_refresh_token?:string} $result
     */
    private function syncRefreshedTokens(Request $request, array $result): void
    {
        if (! empty($result['refreshed_token'])) {
            $request->session()->put('superadmin_auth_token', $result['refreshed_token']);
        }
        if (! empty($result['refreshed_refresh_token'])) {
            $request->session()->put('superadmin_refresh_token', $result['refreshed_refresh_token']);
        }
    }
}
