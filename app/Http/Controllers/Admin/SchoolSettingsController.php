<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\MediaServiceException;
use App\Exceptions\SchoolServiceException;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\School;
use App\Services\School\SchoolServiceClient;
use Illuminate\Validation\ValidationException;

class SchoolSettingsController extends Controller
{
    public function __construct(
        private readonly SchoolServiceClient $schools,
    ) {}
    public function edit()
    {
        $admin = auth('admin')->user();
        $school = $admin->school;
        
        if (!$school && $admin->school_id) {
             $school = School::find($admin->school_id);
        }

        return view('admin.settings.school', compact('school'));
    }

    public function update(Request $request)
    {
        $admin = auth('admin')->user();
        $school = $admin->school;

        if (!$school && $admin->school_id) {
             $school = School::find($admin->school_id);
        }
        
        if (!$school) {
            return back()->with('error', 'Institution not found.');
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'address' => 'nullable|string',
            'city' => 'nullable|string|max:100',
            'state' => 'nullable|string|max:100',
            'pincode' => 'nullable|string|max:20',
            'contact_number' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'website' => 'nullable|url|max:255',
            'logo' => 'nullable|image|max:2048', // 2MB Max
        ]);

        $data = $request->only([
            'name', 'address', 'city', 'state', 'pincode', 
            'contact_number', 'email', 'website'
        ]);

        if ($request->hasFile('logo')) {
            try {
                $data['logo'] = store_admin_upload_or_fail($request->file('logo'), (int) $school->id, 'logos');
            } catch (MediaServiceException $e) {
                throw ValidationException::withMessages([
                    'logo' => $e->getMessage(),
                ]);
            }
        }

        try {
            $result = $this->schools->adminUpdateSchoolProfile(
                $request->session()->get('admin_auth_token'),
                $request->session()->get('admin_refresh_token'),
                $data,
            );
        } catch (SchoolServiceException $e) {
            throw ValidationException::withMessages([
                'name' => 'Institution service is temporarily unavailable. Please try again later.',
            ]);
        }

        if (! empty($result['refreshed_token'])) {
            $request->session()->put('admin_auth_token', $result['refreshed_token']);
        }
        if (! empty($result['refreshed_refresh_token'])) {
            $request->session()->put('admin_refresh_token', $result['refreshed_refresh_token']);
        }

        if (($result['status'] ?? 500) !== 200 || ! ($result['body']['success'] ?? false)) {
            throw ValidationException::withMessages([
                'name' => $result['body']['message'] ?? 'Unable to update institution profile.',
            ]);
        }

        return back()->with('success', 'Institution profile updated successfully.');
    }
}
