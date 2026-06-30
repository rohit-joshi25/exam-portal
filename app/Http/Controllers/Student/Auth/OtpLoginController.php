<?php

namespace App\Http\Controllers\Student\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

class OtpLoginController extends Controller
{
    public function sendOtp(Request $request)
    {
        $validated = $request->validate([
            'phone' => 'required|string|max:20',
        ]);

        $phone = preg_replace('/\s+/', '', $validated['phone']);
        $user = User::where('phone_number', $phone)->where('role', 'student')->where('status', 'active')->first();

        if (!$user) {
            return response()->json(['message' => 'No active student account found for this phone number.'], 404);
        }

        $otp = (string) random_int(100000, 999999);
        Cache::put('student_otp:' . $phone, $otp, now()->addMinutes(10));

        $sent = \App\Services\SmsService::sendOtp($phone, $otp);

        if (!$sent) {
            \Log::warning('Student OTP SMS failed', ['phone' => $phone]);
        }

        return response()->json([
            'message' => $sent ? 'OTP sent to your phone number.' : 'OTP generated but SMS could not be delivered. Please try again.',
            'debug_otp' => app()->environment('local') ? $otp : null,
        ]);
    }

    public function verifyOtp(Request $request)
    {
        $validated = $request->validate([
            'phone' => 'required|string|max:20',
            'otp' => 'required|string|size:6',
        ]);

        $phone = preg_replace('/\s+/', '', $validated['phone']);
        $cached = Cache::get('student_otp:' . $phone);

        if (!$cached || $cached !== $validated['otp']) {
            return back()->withErrors(['otp' => 'Invalid or expired OTP.'])->withInput();
        }

        $user = User::where('phone_number', $phone)->where('role', 'student')->where('status', 'active')->first();
        if (!$user) {
            return back()->withErrors(['phone' => 'Student account not found.'])->withInput();
        }

        Cache::forget('student_otp:' . $phone);
        Auth::login($user, true);
        $request->session()->regenerate();

        if ($user->must_change_password) {
            return redirect()->route('student.password.force');
        }

        return redirect()->intended(route('student.dashboard'));
    }
}
