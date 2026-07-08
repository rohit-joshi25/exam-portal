<?php

namespace App\Http\Controllers\Student\Auth;

use App\Exceptions\IdentityServiceException;
use App\Http\Controllers\Controller;
use App\Services\Auth\IdentityAuthClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ForcePasswordChangeController extends Controller
{
    public function __construct(
        private readonly IdentityAuthClient $identity,
    ) {}

    public function show()
    {
        $user = Auth::user();

        if (! $user || ! $user->must_change_password) {
            return redirect()->route('student.dashboard');
        }

        return view('student.auth.force-password-change');
    }

    public function update(Request $request)
    {
        $user = Auth::user();

        if (! $user || ! $user->must_change_password) {
            return redirect()->route('student.dashboard');
        }

        $validated = $request->validate([
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        try {
            $result = $this->identity->studentForcePasswordChange(
                $request->session()->get('student_auth_token'),
                $validated['password'],
                $validated['password_confirmation'],
            );
        } catch (IdentityServiceException $e) {
            return back()->withErrors([
                'password' => 'Password service is temporarily unavailable. Please try again later.',
            ]);
        }

        if (($result['status'] ?? 500) !== 200 || ! ($result['body']['success'] ?? false)) {
            return back()->withErrors([
                'password' => $result['body']['message'] ?? 'Unable to update password.',
            ]);
        }

        $user->refresh();

        return redirect()
            ->route('student.dashboard')
            ->with('success', 'Password updated successfully. Welcome!');
    }
}
