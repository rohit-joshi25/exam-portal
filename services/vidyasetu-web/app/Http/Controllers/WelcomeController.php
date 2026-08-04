<?php

namespace App\Http\Controllers;

use App\Services\SettingsClient;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WelcomeController extends Controller
{
    public function __construct(
        private readonly SettingsClient $settings,
    ) {}

    public function __invoke(Request $request): View
    {
        $portal = $this->settings->welcomePortal();

        return view('welcome', [
            'portalSectionTitle' => $portal['section_title'],
            'portalLinks' => $portal['links'],
            'studentLoggedIn' => (bool) $request->session()->get('student_auth_token'),
            'adminLoggedIn' => (bool) $request->session()->get('admin_auth_token'),
            'superadminLoggedIn' => (bool) $request->session()->get('superadmin_auth_token'),
        ]);
    }
}
