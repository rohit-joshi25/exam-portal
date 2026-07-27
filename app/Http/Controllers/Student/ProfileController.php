<?php

namespace App\Http\Controllers\Student;

use App\Exceptions\IdentityServiceException;
use App\Exceptions\StudentServiceException;
use App\Http\Controllers\Controller;
use App\Services\Student\StudentServiceClient;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ProfileController extends Controller
{
    public function __construct(
        private readonly \App\Services\Auth\IdentityAuthClient $identity,
        private readonly StudentServiceClient $students,
    ) {}

    public function show(Request $request)
    {
        try {
            $result = $this->students->profile(
                $request->session()->get('student_auth_token'),
                $request->session()->get('student_refresh_token'),
            );
        } catch (StudentServiceException $e) {
            return back()->with('error', $e->getMessage());
        }

        $this->syncRefreshedTokens($request, $result);
        if (($result['status'] ?? 500) !== 200 || ! ($result['body']['success'] ?? false)) {
            return back()->with('error', $result['body']['message'] ?? 'Unable to load profile from student service.');
        }

        $profile = $result['body']['profile'] ?? null;

        return view('student.profile', compact('profile'));
    }

    public function sendPasswordOtp(Request $request)
    {
        $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        try {
            $result = $this->identity->studentSendPasswordChange(
                $request->session()->get('student_auth_token'),
                $request->session()->get('student_refresh_token'),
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
            $request->session()->put('student_password_change_challenge_id', $result['body']['challenge_id']);
        }

        return back()
            ->with('success', 'OTP sent to your email address.')
            ->with('open_password_modal', true)
            ->with('password_otp_step', 'verify');
    }

    public function resendPasswordOtp(Request $request)
    {
        if (! $request->session()->has('student_password_change_challenge_id')) {
            return back()->withErrors([
                'otp' => 'Please enter your new password before requesting an OTP.',
            ]);
        }

        try {
            $result = $this->identity->studentResendPasswordChange(
                $request->session()->get('student_auth_token'),
                $request->session()->get('student_refresh_token'),
            );
        } catch (IdentityServiceException $e) {
            return back()->withErrors([
                'otp' => 'Password service is temporarily unavailable. Please try again later.',
            ]);
        }

        $this->syncRefreshedTokens($request, $result);
        $this->throwIfValidationErrors($result);

        if (! empty($result['body']['challenge_id'])) {
            $request->session()->put('student_password_change_challenge_id', $result['body']['challenge_id']);
        }

        return back()
            ->with('success', 'A new OTP has been sent to your email address.')
            ->with('open_password_modal', true)
            ->with('password_otp_step', 'verify');
    }

    public function updatePassword(Request $request)
    {
        $request->validate([
            'otp' => ['required', 'digits:6'],
        ]);

        $challengeId = $request->session()->get('student_password_change_challenge_id');
        if (! $challengeId) {
            throw ValidationException::withMessages([
                'otp' => 'Password change session expired. Please try again.',
            ]);
        }

        try {
            $result = $this->identity->studentVerifyPasswordChange(
                $request->session()->get('student_auth_token'),
                $request->session()->get('student_refresh_token'),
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

        $request->session()->forget('student_password_change_challenge_id');

        return redirect()
            ->route('student.profile')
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
            $request->session()->put('student_auth_token', $result['refreshed_token']);
        }
        if (! empty($result['refreshed_refresh_token'])) {
            $request->session()->put('student_refresh_token', $result['refreshed_refresh_token']);
        }
    }
}
