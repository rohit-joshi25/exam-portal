<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\IdentityServiceException;
use App\Http\Controllers\Controller;
use App\Models\SecurityLog;
use App\Services\Auth\IdentityAuthClient;
use App\Support\SecurityLogger;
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
        $admin = Auth::guard('admin')->user();

        $recentLogs = SecurityLog::where('guard', 'admin')
            ->where('user_id', $admin->id)
            ->latest()
            ->take(8)
            ->get();

        return view('admin.profile', [
            'admin' => $admin,
            'recentLogs' => $recentLogs,
            'otpExpiresAt' => null,
        ]);
    }

    public function sendPasswordOtp(Request $request)
    {
        $admin = Auth::guard('admin')->user();

        $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        try {
            $result = $this->identity->adminSendPasswordChange(
                $request->session()->get('admin_auth_token'),
                $request->session()->get('admin_refresh_token'),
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
            $request->session()->put('admin_password_change_challenge_id', $result['body']['challenge_id']);
        }

        SecurityLogger::log('admin', $admin->id, 'password_otp_sent', 'Password change OTP sent');

        return back()
            ->with('success', 'OTP sent to your email address.')
            ->with('open_password_modal', true)
            ->with('password_otp_step', 'verify');
    }

    public function resendPasswordOtp(Request $request)
    {
        $admin = Auth::guard('admin')->user();

        if (! $request->session()->has('admin_password_change_challenge_id')) {
            return back()->withErrors([
                'otp' => 'Please enter your new password before requesting an OTP.',
            ]);
        }

        try {
            $result = $this->identity->adminResendPasswordChange(
                $request->session()->get('admin_auth_token'),
                $request->session()->get('admin_refresh_token'),
            );
        } catch (IdentityServiceException $e) {
            return back()->withErrors([
                'otp' => 'Password service is temporarily unavailable. Please try again later.',
            ]);
        }

        $this->syncRefreshedTokens($request, $result);
        $this->throwIfValidationErrors($result);

        if (! empty($result['body']['challenge_id'])) {
            $request->session()->put('admin_password_change_challenge_id', $result['body']['challenge_id']);
        }

        SecurityLogger::log('admin', $admin->id, 'password_otp_resent', 'Password change OTP resent');

        return back()
            ->with('success', 'A new OTP has been sent to your email address.')
            ->with('open_password_modal', true)
            ->with('password_otp_step', 'verify');
    }

    public function updatePassword(Request $request)
    {
        $admin = Auth::guard('admin')->user();

        $request->validate([
            'otp' => ['required', 'digits:6'],
        ]);

        $challengeId = $request->session()->get('admin_password_change_challenge_id');
        if (! $challengeId) {
            throw ValidationException::withMessages([
                'otp' => 'Password change session expired. Please try again.',
            ]);
        }

        try {
            $result = $this->identity->adminVerifyPasswordChange(
                $request->session()->get('admin_auth_token'),
                $request->session()->get('admin_refresh_token'),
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

        $request->session()->forget('admin_password_change_challenge_id');

        SecurityLogger::log('admin', $admin->id, 'password_updated', 'Admin password updated with OTP');

        return redirect()
            ->route('admin.profile')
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
            $request->session()->put('admin_auth_token', $result['refreshed_token']);
        }
        if (! empty($result['refreshed_refresh_token'])) {
            $request->session()->put('admin_refresh_token', $result['refreshed_refresh_token']);
        }
    }
}
