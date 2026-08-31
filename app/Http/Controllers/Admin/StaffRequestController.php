<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\SchoolServiceException;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Admin;
use App\Models\StaffRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use App\Services\School\SchoolServiceClient;

class StaffRequestController extends Controller
{
    public function __construct(
        private readonly SchoolServiceClient $schools,
    ) {}

    /**
     * STEP 1 – Basic Info
     */
    public function step1()
    {
        $data = session('staff_wizard.step1', []);
        return view('admin.staff.wizard.step1', compact('data'));
    }

    public function postStep1(Request $request)
    {
        $validated = $request->validate([
            'name'       => 'required|string|max:255',
            'email'      => 'required|email|
                            unique:admins,email|
                            unique:users,email|
                            unique:staff_requests,email',
            'mobile'     => 'required|digits:10',
            'staff_type' => 'required|in:teacher,admin_staff,librarian,lab_assistant',
            'photo'      => 'nullable|image|max:2048',
            'aadhaar_name'   => 'nullable|string|max:191',
            'aadhaar_number' => 'nullable|digits:12',
            'aadhaar_dob'    => 'nullable|date',
            'aadhaar_gender' => 'nullable|in:male,female,other',
        ]);

        if ($request->hasFile('photo')) {
            $schoolId = (int) Auth::guard('admin')->user()->school_id;
            $validated['photo'] = store_admin_upload($request->file('photo'), $schoolId, 'staff-photos');
        } else {
            $validated['photo'] = session('staff_wizard.step1.photo');
        }

        session(['staff_wizard.step1' => $validated]);

        return redirect()->route('admin.staff.create.step2');
    }

    /**
     * STEP 2 – Professional Details
     */
    public function step2()
    {
        if (!session()->has('staff_wizard.step1')) {
            return redirect()->route('admin.staff.create.step1');
        }

        $step1 = session('staff_wizard.step1');
        $data  = session('staff_wizard.step2', []);

        return view('admin.staff.wizard.step2', compact('step1', 'data'));
    }

    public function postStep2(Request $request)
    {
        $staffType = session('staff_wizard.step1.staff_type');

        $rules = $staffType === 'teacher'
            ? [
                'qualification'          => 'required|string',
                'subject_specialization' => 'required|string',
                'experience_years'       => 'nullable|integer|min:0',
            ]
            : [
                'department'  => 'required|string',
                'designation' => 'required|string',
            ];

        $validated = $request->validate($rules);

        session(['staff_wizard.step2' => $validated]);

        return redirect()->route('admin.staff.create.step3');
    }

    /**
     * STEP 3 – Role & Access
     */
    public function step3()
    {
        if (!session()->has('staff_wizard.step2')) {
            return redirect()->route('admin.staff.create.step2');
        }

        $data = session('staff_wizard.step3', []);
        return view('admin.staff.wizard.step3', compact('data'));
    }

    public function postStep3(Request $request)
    {
        $validated = $request->validate([
            'role'     => 'required|in:staff,sub_admin,invigilator',
            'password' => 'required|string|min:8|confirmed',
            'login_method' => 'required|in:password,otp',
            'two_factor'   => 'boolean',
        ]);

        $validated['two_factor'] = $request->has('two_factor');

        // Keep plaintext here — institution-service encrypts at rest; identity hashes on approve.
        // Pre-hashing broke SuperAdmin approve (identity createAdmin expects plaintext).
        unset($validated['password_confirmation']);
        session(['staff_wizard.step3' => $validated]);

        return redirect()->route('admin.staff.create.review');
    }

    /**
     * STEP 4 – Review
     */
    public function review()
    {
        if (!session()->has('staff_wizard.step3')) {
            return redirect()->route('admin.staff.create.step3');
        }

        $wizardData = session('staff_wizard');
        return view('admin.staff.wizard.review', compact('wizardData'));
    }

    /**
     * FINAL SUBMIT – Create Request
     */
    public function submit(Request $request)
    {
        $data = session('staff_wizard');

        if (
            StaffRequest::where('email', $data['step1']['email'])
            ->where('status', 'pending_verification')
            ->exists()
        ) {
            return redirect()
                ->route('admin.staff.create.step1')
                ->with('error', 'A staff request for this email is already pending.');
        }

        try {
            $result = $this->schools->adminCreateStaffRequest(
                $request->session()->get('admin_auth_token'),
                $request->session()->get('admin_refresh_token'),
                [
                    'name' => $data['step1']['name'],
                    'email' => $data['step1']['email'],
                    'mobile' => $data['step1']['mobile'],
                    'photo' => $data['step1']['photo'] ?? null,
                    'staff_type' => $data['step1']['staff_type'],
                    'aadhaar_name' => $data['step1']['aadhaar_name'] ?? null,
                    'aadhaar_number' => $data['step1']['aadhaar_number'] ?? null,
                    'aadhaar_dob' => $data['step1']['aadhaar_dob'] ?? null,
                    'aadhaar_gender' => $data['step1']['aadhaar_gender'] ?? null,
                    'professional_details' => $data['step2'],
                    'role' => $data['step3']['role'],
                    'password' => $data['step3']['password'],
                    'login_method' => $data['step3']['login_method'],
                    'two_factor' => $data['step3']['two_factor'],
                ],
            );
        } catch (SchoolServiceException $e) {
            Log::warning('School service unavailable for staff create, falling back to local DB', [
                'message' => $e->getMessage(),
            ]);

            try {
                $actor = Auth::guard('admin')->user();
                $this->createStaffLocally($data, (int) $actor->school_id, (int) $actor->id);
                session()->forget('staff_wizard');

                return redirect()
                    ->route('admin.staff.index')
                    ->with('success', 'Staff member created successfully.');
            } catch (\Throwable $localError) {
                return redirect()
                    ->route('admin.staff.create.review')
                    ->with('error', 'Unable to create staff member. Please try again.');
            }
        }

        if (! empty($result['refreshed_token'])) {
            $request->session()->put('admin_auth_token', $result['refreshed_token']);
        }
        if (! empty($result['refreshed_refresh_token'])) {
            $request->session()->put('admin_refresh_token', $result['refreshed_refresh_token']);
        }

        if (($result['status'] ?? 500) !== 201 || ! ($result['body']['success'] ?? false)) {
            return redirect()
                ->route('admin.staff.create.review')
                ->with('error', $result['body']['message'] ?? 'Unable to create staff member.');
        }

        session()->forget('staff_wizard');

        return redirect()
            ->route('admin.staff.index')
            ->with('success', 'Staff member created successfully.');
    }

    /**
     * Local DB fallback when school-service micro is unavailable.
     *
     * @param  array<string, mixed>  $data
     */
    private function createStaffLocally(array $data, int $schoolId, int $requesterId): Admin
    {
        return Admin::query()->create([
            'school_id' => $schoolId,
            'name' => $data['step1']['name'],
            'email' => $data['step1']['email'],
            'mobile' => $data['step1']['mobile'],
            'photo' => $data['step1']['photo'] ?? null,
            'staff_type' => $data['step1']['staff_type'],
            'aadhaar_name' => $data['step1']['aadhaar_name'] ?? null,
            'aadhaar_number' => $data['step1']['aadhaar_number'] ?? null,
            'aadhaar_dob' => $data['step1']['aadhaar_dob'] ?? null,
            'aadhaar_gender' => $data['step1']['aadhaar_gender'] ?? null,
            'professional_details' => $data['step2'],
            'role' => $data['step3']['role'],
            'password' => $data['step3']['password'],
            'login_method' => $data['step3']['login_method'],
            'two_factor' => (bool) ($data['step3']['two_factor'] ?? false),
            'status' => 'active',
        ]);
    }
}
