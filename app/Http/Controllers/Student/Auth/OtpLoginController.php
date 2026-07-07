<?php

namespace App\Http\Controllers\Student\Auth;

use App\Exceptions\StudentAuthServiceException;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Student\Auth\Concerns\CompletesStudentMicroLogin;
use App\Services\Auth\StudentAuthClient;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class OtpLoginController extends Controller
{
    use CompletesStudentMicroLogin;

    public function __construct(
        private readonly StudentAuthClient $studentAuthClient,
    ) {}

    public function sendOtp(Request $request)
    {
        $validated = $request->validate([
            'phone' => 'required|string|max:20',
        ]);

        $phone = $this->normalizeStudentPhone($validated['phone']);
        if ($phone === null) {
            throw ValidationException::withMessages([
                'phone' => 'Enter a valid 10-digit phone number.',
            ]);
        }

        try {
            $result = $this->studentAuthClient->sendOtp($phone);
        } catch (StudentAuthServiceException $e) {
            return response()->json([
                'message' => 'Login service is temporarily unavailable. Please try again later.',
            ], 503);
        }

        return response()->json($result['body'], $result['status']);
    }

    public function verifyOtp(Request $request)
    {
        $validated = $request->validate([
            'phone' => 'required|string|max:20',
            'otp' => 'required|string|regex:/^\d{6}$/',
        ]);

        $phone = $this->normalizeStudentPhone($validated['phone']);
        if ($phone === null) {
            throw ValidationException::withMessages([
                'phone' => 'Enter a valid 10-digit phone number.',
            ]);
        }

        try {
            $result = $this->studentAuthClient->verifyOtp($phone, $validated['otp']);
        } catch (StudentAuthServiceException $e) {
            return back()->withErrors([
                'otp' => 'Login service is temporarily unavailable. Please try again later.',
            ])->withInput();
        }

        if (! ($result['success'] ?? false)) {
            return back()->withErrors([
                'otp' => $result['message'] ?? 'Invalid or expired OTP.',
            ])->withInput();
        }

        return $this->completeStudentMicroLogin($request, $result, 'otp');
    }
}
