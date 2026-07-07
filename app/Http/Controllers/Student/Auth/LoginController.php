<?php

namespace App\Http\Controllers\Student\Auth;

use App\Exceptions\StudentAuthServiceException;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Student\Auth\Concerns\CompletesStudentMicroLogin;
use App\Services\Auth\StudentAuthClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{
    use CompletesStudentMicroLogin;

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

        if (! ($result['success'] ?? false)) {
            return back()->withErrors([
                'email' => $result['message'] ?? 'Invalid credentials or your account is inactive.',
            ])->onlyInput('email');
        }

        return $this->completeStudentMicroLogin(
            $request,
            $result,
            'email',
            $request->boolean('remember'),
        );
    }

    public function logout(Request $request)
    {
        $this->studentAuthClient->logout($request->session()->get('student_auth_token'));

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('student.login');
    }
}
