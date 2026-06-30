<?php

namespace App\Http\Controllers;

use App\Models\Setting;

class WelcomeController extends Controller
{
    public function index()
    {
        return view('welcome', [
            'portalSectionTitle' => Setting::welcomePortalSectionTitle(),
            'portalLinks' => Setting::welcomePortalLinks(),
        ]);
    }
}
