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
        $sessionUser = $request->session()->get('student_user', []);
        if (! is_array($sessionUser)) {
            $sessionUser = [];
        }

        try {
            $body = $this->bffGet($request, '/api/v1/profile');
            $raw = $body['student'] ?? $body['profile'] ?? $body['user'] ?? [];
            if (! is_array($raw)) {
                $raw = [];
            }
            if (empty($raw['aadhar_number']) && ! empty($raw['aadhaar_number'])) {
                $raw['aadhar_number'] = $raw['aadhaar_number'];
            }
            $student = web_object(array_merge($sessionUser, array_filter(
                $raw,
                static fn (mixed $value): bool => $value !== null && $value !== ''
            )));
        } catch (\Throwable $e) {
            return view('student.profile', [
                'student' => student_user(),
                'loadError' => $e->getMessage(),
                'otpExpiresAt' => $this->otpExpiresAt($request->session()->get('student_password_otp_expires_at')),
            ]);
        }

        $this->rememberStudentProfile($request, $student);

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

    private function rememberStudentProfile(Request $request, mixed $student): void
    {
        if (! is_object($student)) {
            return;
        }

        $current = $request->session()->get('student_user', []);
        if (! is_array($current)) {
            $current = [];
        }

        $createdAt = $student->created_at ?? null;
        if ($createdAt instanceof \DateTimeInterface) {
            $createdAt = $createdAt->format(\DateTimeInterface::ATOM);
        }

        $request->session()->put('student_user', array_merge($current, [
            'id' => $student->id ?? ($current['id'] ?? null),
            'name' => $student->name ?? ($current['name'] ?? null),
            'email' => $student->email ?? ($current['email'] ?? null),
            'phone_number' => $student->phone_number ?? null,
            'aadhar_number' => $student->aadhar_number ?? null,
            'address' => $student->address ?? null,
            'grade' => $student->grade ?? null,
            'admission_number' => $student->admission_number ?? null,
            'school_id' => $student->school_id ?? ($current['school_id'] ?? null),
            'school_name' => $student->school_name ?? (is_object($student->school ?? null) ? $student->school->name : null),
            'school' => is_object($student->school ?? null)
                ? ['id' => $student->school->id ?? null, 'name' => $student->school->name ?? null]
                : ($current['school'] ?? null),
            'photo' => $student->photo ?? ($current['photo'] ?? null),
            'status' => $student->status ?? ($current['status'] ?? null),
            'created_at' => $createdAt ?? ($current['created_at'] ?? null),
        ]));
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
