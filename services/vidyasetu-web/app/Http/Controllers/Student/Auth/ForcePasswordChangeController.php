<?php

namespace App\Http\Controllers\Student\Auth;

use App\Http\Controllers\Controller;
use App\Services\IdentityClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;

class ForcePasswordChangeController extends Controller
{
    public function __construct(
        private readonly IdentityClient $identity,
    ) {}

    public function show(Request $request): View|RedirectResponse
    {
        if (! $this->mustChange($request)) {
            return redirect()->route('student.dashboard');
        }

        return view('student.auth.force-password-change');
    }

    public function update(Request $request): RedirectResponse
    {
        if (! $this->mustChange($request)) {
            return redirect()->route('student.dashboard');
        }

        $validated = $request->validate([
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'password_confirmation' => ['required', 'string', 'min:8'],
        ]);

        try {
            $result = $this->identity->post(
                '/api/v1/student/password/force-change',
                [
                    'password' => $validated['password'],
                    'password_confirmation' => $validated['password_confirmation'],
                ],
                (string) $request->session()->get('student_auth_token', '')
            );
        } catch (ServiceUnavailableHttpException $e) {
            throw $e;
        } catch (RuntimeException $e) {
            throw ValidationException::withMessages([
                'password' => $e->getMessage(),
            ]);
        }

        $status = (int) ($result['status'] ?? 500);
        $body = is_array($result['body'] ?? null) ? $result['body'] : [];

        if ($status === 422 && is_array($body['errors'] ?? null)) {
            throw ValidationException::withMessages($body['errors']);
        }

        if ($status !== 200 || ($body['success'] ?? false) === false) {
            throw ValidationException::withMessages([
                'password' => (string) ($body['message'] ?? 'Unable to update password.'),
            ]);
        }

        $user = $request->session()->get('student_user', []);
        if (is_array($user)) {
            $user['must_change_password'] = false;
            $request->session()->put('student_user', $user);
        }
        $request->session()->forget('student_must_change_password');

        return redirect()
            ->route('student.dashboard')
            ->with('success', 'Password updated successfully. Welcome!');
    }

    private function mustChange(Request $request): bool
    {
        if ($request->session()->get('student_must_change_password')) {
            return true;
        }

        $user = $request->session()->get('student_user', []);

        return is_array($user) && ! empty($user['must_change_password']);
    }
}
