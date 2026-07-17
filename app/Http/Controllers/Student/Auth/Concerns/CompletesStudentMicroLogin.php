<?php

namespace App\Http\Controllers\Student\Auth\Concerns;

use App\Services\Auth\LocalActorSyncService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

trait CompletesStudentMicroLogin
{
    /**
     * @param  array<string, mixed>  $result
     */
    protected function completeStudentMicroLogin(
        Request $request,
        array $result,
        string $errorField = 'email',
        bool $remember = false,
    ) {
        $userId = (int) ($result['user']['id'] ?? 0);
        if ($userId <= 0) {
            return back()->withErrors([
                $errorField => 'Login service returned an invalid response. Please try again later.',
            ])->withInput();
        }

        $user = app(LocalActorSyncService::class)->syncStudent($userId, $result['user'] ?? []);
        if ($user === null) {
            return back()->withErrors([
                $errorField => 'Student account missing locally (identity id '.$userId.').',
            ])->withInput();
        }

        Auth::login($user, $remember);
        $request->session()->regenerate();
        $request->session()->put('student_auth_token', $result['token'] ?? null);
        $request->session()->put('student_refresh_token', $result['refresh_token'] ?? null);

        if (Auth::user()?->must_change_password) {
            return redirect()->route('student.password.force');
        }

        return redirect()->intended(route('student.dashboard'));
    }

    protected function normalizeStudentPhone(string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        return strlen($digits) === 10 ? $digits : null;
    }
}
