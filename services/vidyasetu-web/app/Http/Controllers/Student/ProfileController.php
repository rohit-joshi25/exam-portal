<?php

namespace App\Http\Controllers\Student;

use App\Services\IdentityClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;

class ProfileController extends StudentController
{
    public function __construct(
        \App\Services\BffClient $bff,
        private readonly IdentityClient $identity,
    ) {
        parent::__construct($bff);
    }

    public function show(Request $request): View
    {
        try {
            $body = $this->bffGet($request, '/api/v1/profile');
            $student = web_object($body['student'] ?? $body['profile'] ?? $body['user'] ?? []);
        } catch (RuntimeException $e) {
            return view('student.profile', [
                'student' => student_user(),
                'loadError' => $e->getMessage(),
                'otpExpiresAt' => $this->otpExpiresAt($request->session()->get('student_password_otp_expires_at')),
            ]);
        }

        return view('student.profile', [
            'student' => $student ?? student_user(),
            'loadError' => null,
            'otpExpiresAt' => $this->otpExpiresAt($request->session()->get('student_password_otp_expires_at')),
        ]);
    }

    public function sendPasswordOtp(Request $request): RedirectResponse
    {
        $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $result = $this->identityPost($request, '/api/v1/student/password/change/send', [
            'current_password' => $request->string('current_password')->toString(),
            'password' => $request->string('password')->toString(),
            'password_confirmation' => $request->string('password_confirmation')->toString(),
        ]);

        $this->throwIdentityErrors($result, 'password');

        if (! empty($result['body']['challenge_id'])) {
            $request->session()->put('student_password_change_challenge_id', $result['body']['challenge_id']);
        }
        if (! empty($result['body']['expires_at'])) {
            $request->session()->put('student_password_otp_expires_at', $result['body']['expires_at']);
        }

        return back()
            ->with('success', 'OTP sent to your email address.')
            ->with('open_password_modal', true)
            ->with('password_otp_step', 'verify');
    }

    public function resendPasswordOtp(Request $request): RedirectResponse
    {
        if (! $request->session()->has('student_password_change_challenge_id')) {
            return back()->withErrors([
                'otp' => 'Please enter your new password before requesting an OTP.',
            ])->with('open_password_modal', true);
        }

        $result = $this->identityPost($request, '/api/v1/student/password/change/resend', []);
        $this->throwIdentityErrors($result, 'otp');

        if (! empty($result['body']['challenge_id'])) {
            $request->session()->put('student_password_change_challenge_id', $result['body']['challenge_id']);
        }
        if (! empty($result['body']['expires_at'])) {
            $request->session()->put('student_password_otp_expires_at', $result['body']['expires_at']);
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

        $challengeId = $request->session()->get('student_password_change_challenge_id');
        if (! $challengeId) {
            throw ValidationException::withMessages([
                'otp' => 'Password change session expired. Please try again.',
            ]);
        }

        $result = $this->identityPost($request, '/api/v1/student/password/change/verify', [
            'challenge_id' => (string) $challengeId,
            'otp' => $request->string('otp')->toString(),
        ]);

        $this->throwIdentityErrors($result, 'otp');

        $request->session()->forget([
            'student_password_change_challenge_id',
            'student_password_otp_expires_at',
        ]);

        return redirect()
            ->route('student.profile')
            ->with('success', 'Your password has been updated successfully.');
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status:int,body:array<string,mixed>}
     */
    private function identityPost(Request $request, string $path, array $data): array
    {
        try {
            return $this->identity->post(
                $path,
                $data,
                (string) $request->session()->get('student_auth_token', '')
            );
        } catch (ServiceUnavailableHttpException $e) {
            throw $e;
        } catch (RuntimeException $e) {
            throw ValidationException::withMessages([
                'password' => $e->getMessage(),
            ]);
        }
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
