<?php

namespace App\Http\Controllers\Student\Auth\Concerns;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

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

        Auth::loginUsingId($userId, $remember);
        $request->session()->regenerate();
        $request->session()->put('student_auth_token', $result['token'] ?? null);
        $request->session()->put('student_refresh_token', $result['refresh_token'] ?? null);

        // One student = one active portal session. New login kicks other devices.
        $this->invalidateOtherStudentSessions($userId, $request->session()->getId());
        $this->rotateStudentRememberToken($userId);

        if (Auth::user()?->must_change_password) {
            return redirect()->route('student.password.force')
                ->with('success', 'Signed in. Any other device sessions were signed out.');
        }

        return redirect()->intended(route('student.dashboard'))
            ->with('success', 'Signed in. Any other device sessions were signed out.');
    }

    /**
     * Drop every other database session for this student (other browsers / devices).
     */
    protected function invalidateOtherStudentSessions(int $userId, string $currentSessionId): void
    {
        if (config('session.driver') !== 'database') {
            return;
        }

        DB::table(config('session.table', 'sessions'))
            ->where('user_id', $userId)
            ->where('id', '!=', $currentSessionId)
            ->delete();
    }

    /**
     * Invalidate remember-me cookies on other devices.
     */
    protected function rotateStudentRememberToken(int $userId): void
    {
        $user = Auth::user();
        if (! $user || (int) $user->id !== $userId) {
            return;
        }

        $user->setRememberToken(Str::random(60));
        $user->save();
    }

    protected function normalizeStudentPhone(string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        return strlen($digits) === 10 ? $digits : null;
    }
}
