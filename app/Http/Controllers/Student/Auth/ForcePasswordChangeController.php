<?php

namespace App\Http\Controllers\Student\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class ForcePasswordChangeController extends Controller
{
    public function show()
    {
        $user = Auth::user();

        if (!$user || !$user->must_change_password) {
            return redirect()->route('student.dashboard');
        }

        return view('student.auth.force-password-change');
    }

    public function update(Request $request)
    {
        $user = Auth::user();

        if (!$user || !$user->must_change_password) {
            return redirect()->route('student.dashboard');
        }

        $validated = $request->validate([
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        if (Hash::check($validated['password'], $user->password)) {
            return back()->withErrors([
                'password' => 'Choose a password different from your temporary one.',
            ]);
        }

        $user->update([
            'password' => $validated['password'],
            'must_change_password' => false,
        ]);

        return redirect()
            ->route('student.dashboard')
            ->with('success', 'Password updated successfully. Welcome!');
    }
}
