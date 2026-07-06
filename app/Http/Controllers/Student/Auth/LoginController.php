<?php

namespace App\Http\Controllers\Student\Auth;

use App\Exceptions\StudentAuthServiceException;
use App\Http\Controllers\Controller;
use App\Services\Auth\StudentAuthClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{
    public function __construct(
        private readonly StudentAuthClient $studentAuthClient,
    ) {}

    public function showLoginForm()
    {
        if (Auth::check() && Auth::user()->role === 'student') {
            return redirect()->route('student.dashboard');
        }
        return view('student.auth.login');
    }

    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        if ($this->studentAuthClient->isEnabled()) {
            return $this->loginViaMicroservice($request);
        }

        return $this->loginViaMonolith($request);
    }

    public function logout(Request $request)
    {
        if ($this->studentAuthClient->isEnabled()) {
            $this->studentAuthClient->logout($request->session()->get('student_auth_token'));
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('student.login');
    }

    private function loginViaMicroservice(Request $request)
    {
        try {
            $result = $this->studentAuthClient->login(
                $request->string('email')->toString(),
                $request->string('password')->toString(),
            );
        } catch (StudentAuthServiceException $e) {
            return back()->withErrors([
                'email' => 'Login service is temporarily unavailable. Please try again later.',
            ])->onlyInput('email');
        }

        if (!($result['success'] ?? false)) {
            return back()->withErrors([
                'email' => $result['message'] ?? 'Invalid credentials or your account is inactive.',
            ])->onlyInput('email');
        }

        $userId = (int) ($result['user']['id'] ?? 0);
        if ($userId <= 0) {
            return back()->withErrors([
                'email' => 'Login service returned an invalid response. Please try again later.',
            ])->onlyInput('email');
        }

        Auth::loginUsingId($userId, $request->boolean('remember'));
        $request->session()->regenerate();
        $request->session()->put('student_auth_token', $result['token'] ?? null);

        if (Auth::user()?->must_change_password) {
            return redirect()->route('student.password.force');
        }

        return redirect()->intended(route('student.dashboard'));
    }

    private function loginViaMonolith(Request $request)
    {
        $credentials = [
            'email' => $request->email,
            'password' => $request->password,
            'role' => 'student',
            'status' => 'active',
        ];

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();

            if (Auth::user()->must_change_password) {
                return redirect()->route('student.password.force');
            }

            return redirect()->intended(route('student.dashboard'));
        }

        return back()->withErrors([
            'email' => 'Invalid credentials or your account is inactive.',
        ])->onlyInput('email');
    }
}
