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
            'password_confirmation' => ['required', 'string', 'min:8'],
        ]);

        try {
            $result = $this->identity->studentForcePasswordChangeWithRefresh(
                $request->session()->get('student_auth_token'),
                $request->session()->get('student_refresh_token'),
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

        $this->syncRefreshedTokens($request, $result);

        if (method_exists($user, 'refresh')) {
            $user->refresh();
        }

        return redirect()
            ->route('student.dashboard')
            ->with('success', 'Password updated successfully. Welcome!');
    }

    /**
     * @param array{refreshed_token?:string,refreshed_refresh_token?:string} $result
     */
    private function syncRefreshedTokens(Request $request, array $result): void
    {
        if (! empty($result['refreshed_token'])) {
            $request->session()->put('student_auth_token', $result['refreshed_token']);
        }
        if (! empty($result['refreshed_refresh_token'])) {
            $request->session()->put('student_refresh_token', $result['refreshed_refresh_token']);
        }
    }
}
