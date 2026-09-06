<?php

namespace App\Http\Controllers\Student;

use App\Exceptions\IdentityServiceException;
use App\Exceptions\StudentServiceException;
use App\Http\Controllers\Controller;
use App\Models\ExamRegistration;
use App\Models\User;
use App\Services\Student\StudentServiceClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class ProfileController extends Controller
{
    public function __construct(
        private readonly \App\Services\Auth\IdentityAuthClient $identity,
        private readonly StudentServiceClient $students,
    ) {}

    public function show(Request $request)
    {
        /** @var User $user */
        $user = Auth::user();
        $user->loadMissing('school');

        $student = User::query()->with('school')->find($user->id) ?? $user;

        $microProfile = null;
        if ($this->students->isEnabled()) {
            try {
                $result = $this->students->studentProfile(
                    $request->session()->get('student_auth_token'),
                    $request->session()->get('student_refresh_token'),
                );
                $this->syncStudentRefreshedTokens($request, $result);
                if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false)) {
                    $microProfile = $result['body']['profile'] ?? null;
                }
            } catch (StudentServiceException $e) {
                Log::warning('Student profile micro unavailable', ['message' => $e->getMessage()]);
            }
        }

        if (is_array($microProfile)) {
            foreach (['phone_number', 'aadhar_number', 'address', 'admission_number', 'grade', 'photo', 'status'] as $field) {
                if (! empty($microProfile[$field]) && empty($student->{$field})) {
                    $student->{$field} = $microProfile[$field];
                }
            }
        }

        $registrations = ExamRegistration::query()
            ->with('exam:id,title,subject,academic_session')
            ->where('user_id', $student->id)
            ->whereIn('payment_status', [
                ExamRegistration::PAYMENT_PAID,
                ExamRegistration::PAYMENT_ADMIN_PAID,
            ])
            ->latest()
            ->get();

        $latestReg = $registrations->first();
        $form = is_array($latestReg?->form_data) ? $latestReg->form_data : [];

        if ($latestReg) {
            if (empty($student->address) && ! empty($form['address'])) {
                $student->address = (string) $form['address'];
            }
            if (empty($student->phone_number) && ! empty($latestReg->phone)) {
                $student->phone_number = (string) $latestReg->phone;
            }
            if (empty($student->grade) && ! empty($latestReg->grade)) {
                $student->grade = (string) $latestReg->grade;
            }
        }

        $profileExtras = [
            'date_of_birth' => $form['date_of_birth'] ?? null,
            'gender' => $form['gender'] ?? null,
            'pincode' => $form['pincode'] ?? null,
            'city' => $latestReg->city ?? ($form['city'] ?? null),
            'state' => $latestReg->state ?? ($form['state'] ?? null),
            'parent_name' => $form['parent_name'] ?? null,
            'parent_relation' => $form['parent_relation'] ?? null,
            'parent_phone' => $form['parent_phone'] ?? null,
            'parent_email' => $form['parent_email'] ?? null,
            'registration_school_name' => $latestReg->school_name ?? null,
        ];

        return view('student.profile', [
            'student' => $student,
            'registrations' => $registrations,
            'profileExtras' => $profileExtras,
            'photoUrl' => public_storage_url($student->photo),
        ]);
    }

    public function updateDetails(Request $request)
    {
        $validated = $request->validate([
            'phone_number' => ['required', 'digits:10'],
            'address' => ['required', 'string', 'max:1000'],
        ]);

        /** @var User $user */
        $user = Auth::user();

        if ($this->students->isEnabled()) {
            try {
                $result = $this->students->studentUpdateProfile(
                    $request->session()->get('student_auth_token'),
                    $request->session()->get('student_refresh_token'),
                    $validated,
                );
                $this->syncStudentRefreshedTokens($request, $result);

                if (($result['status'] ?? 500) === 422) {
                    $errors = $result['body']['errors'] ?? [];
                    if (is_array($errors) && $errors !== []) {
                        throw ValidationException::withMessages($errors);
                    }
                }

                if (($result['status'] ?? 500) !== 200 || ! ($result['body']['success'] ?? false)) {
                    throw ValidationException::withMessages([
                        'phone_number' => $result['body']['message'] ?? 'Unable to update profile details.',
                    ]);
                }
            } catch (StudentServiceException $e) {
                Log::warning('Student profile update micro unavailable, saving locally', [
                    'message' => $e->getMessage(),
                ]);
                $user->forceFill($validated)->save();
            }
        } else {
            $user->forceFill($validated)->save();
        }

        $fresh = User::query()->find($user->id) ?? $user->fresh();
        if ($fresh) {
            Auth::setUser($fresh);
        }

        return redirect()
            ->route('student.profile')
            ->with('success', 'Profile details updated successfully.');
    }

    public function updatePhoto(Request $request)
    {
        $request->validate([
            'photo' => ['required', 'image', 'max:2048'],
        ]);

        $user = Auth::user();
        $photoPath = null;

        if ($this->students->isEnabled()) {
            try {
                $result = $this->students->studentUploadProfilePhoto(
                    $request->session()->get('student_auth_token'),
                    $request->session()->get('student_refresh_token'),
                    $request->file('photo'),
                );
                $this->syncStudentRefreshedTokens($request, $result);

                if (($result['status'] ?? 500) === 422) {
                    $errors = $result['body']['errors'] ?? [];
                    if (is_array($errors) && $errors !== []) {
                        throw ValidationException::withMessages($errors);
                    }
                }

                if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false)) {
                    $photoPath = $result['body']['profile']['photo'] ?? null;
                } else {
                    Log::warning('Student profile photo micro call failed, falling back to local upload', [
                        'status' => $result['status'] ?? null,
                        'message' => $result['body']['message'] ?? null,
                    ]);
                }
            } catch (StudentServiceException $e) {
                Log::warning('Student service unavailable for profile photo, falling back', [
                    'message' => $e->getMessage(),
                ]);
            }
        }

        if ($photoPath === null) {
            $photoPath = store_admin_upload(
                $request->file('photo'),
                (int) $user->school_id,
                'students/photos',
            );
        }

        $user->forceFill(['photo' => $photoPath])->save();
        Auth::setUser($user->fresh());

        return redirect()
            ->route('student.profile')
            ->with('success', 'Profile photo updated successfully.');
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
     * @param  array{refreshed_token?:string,refreshed_refresh_token?:string}  $result
     */
    private function syncRefreshedTokens(Request $request, array $result): void
    {
        $this->syncStudentRefreshedTokens($request, $result);
    }

    /**
     * @param  array{refreshed_token?:string,refreshed_refresh_token?:string}  $result
     */
    private function syncStudentRefreshedTokens(Request $request, array $result): void
    {
        if (! empty($result['refreshed_token'])) {
            $request->session()->put('student_auth_token', $result['refreshed_token']);
        }
        if (! empty($result['refreshed_refresh_token'])) {
            $request->session()->put('student_refresh_token', $result['refreshed_refresh_token']);
        }
    }
}
