<?php

namespace App\Http\Controllers;

use App\Services\BffClient;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class PortalDashboardController extends Controller
{
    public function __construct(
        private readonly BffClient $bff,
    ) {}

    public function student(Request $request): View
    {
        return $this->dashboard($request, 'student', 'student.dashboard');
    }

    public function admin(Request $request): View
    {
        return $this->dashboard($request, 'admin', 'admin.dashboard');
    }

    public function superadmin(Request $request): View
    {
        return $this->dashboard($request, 'superadmin', 'superadmin.dashboard');
    }

    private function dashboard(Request $request, string $portal, string $view): View
    {
        $token = (string) $request->attributes->get('bearer_token', '');
        $payload = null;
        $error = null;

        try {
            $result = $this->bff->get($portal, '/api/v1/dashboard', $token);
            if (($result['status'] ?? 500) === 200 && is_array($result['body'] ?? null)) {
                $payload = $result['body'];
            } else {
                $error = is_array($result['body'] ?? null)
                    ? ($result['body']['message'] ?? 'Unable to load dashboard from BFF.')
                    : 'Unable to load dashboard from BFF.';
            }
        } catch (RuntimeException $e) {
            $error = $e->getMessage();
        }

        return view($view, [
            'portal' => $portal,
            'user' => $request->session()->get($portal.'_user', []),
            'dashboard' => $payload,
            'error' => $error,
        ]);
    }
}
