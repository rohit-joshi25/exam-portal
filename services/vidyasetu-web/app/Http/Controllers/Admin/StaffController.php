<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\CallsAdminBff;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class StaffController extends Controller
{
    use CallsAdminBff;

    public function index(Request $request): View
    {
        $tab = (string) $request->query('tab', 'staff');
        $status = (string) $request->query('status', 'all');
        $staff = $this->emptyPaginator($request, 20);
        $requests = $this->emptyPaginator($request, 20);

        try {
            if ($tab === 'requests') {
                $requests = $this->paginateFromBody(
                    $request,
                    $this->bffGet($request, '/api/v1/staff-requests', array_filter([
                        'search' => $request->query('search'),
                        'status' => in_array($status, ['pending', 'approved', 'rejected'], true) ? $status : null,
                        'page' => $request->query('page'),
                        'per_page' => 20,
                    ], fn ($v) => $v !== null && $v !== '')),
                    'data'
                );
            } else {
                $body = $this->bffGet($request, '/api/v1/staff', array_filter([
                    'search' => $request->query('search'),
                    'page' => $request->query('page'),
                    'per_page' => 20,
                ], fn ($v) => $v !== null && $v !== ''));
                $key = isset($body['staff']) ? 'staff' : 'data';
                $staff = $this->paginateFromBody($request, $body, $key);
            }
        } catch (RuntimeException $e) {
            $this->flashBffError($request, $e);
        }

        return view('admin.staff.index', [
            'staff' => $staff,
            'requests' => $requests,
            'tab' => $tab,
            'status' => $status,
        ]);
    }

    public function step1(Request $request): View
    {
        return view('admin.staff.wizard.step1', [
            'data' => $request->session()->get('staff_wizard.step1', []),
        ]);
    }

    public function postStep1(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email',
            'mobile' => 'required|digits:10',
            'staff_type' => 'required|in:teacher,admin_staff,librarian,lab_assistant',
            'photo' => 'nullable|image|max:2048',
            'aadhaar_name' => 'nullable|string|max:191',
            'aadhaar_number' => 'nullable|digits:12',
            'aadhaar_dob' => 'nullable|date',
            'aadhaar_gender' => 'nullable|in:male,female,other',
        ]);

        unset($validated['photo']);
        $validated['photo'] = $request->session()->get('staff_wizard.step1.photo');

        $request->session()->put('staff_wizard.step1', $validated);

        return redirect()->route('admin.staff.create.step2');
    }

    public function step2(Request $request): View|RedirectResponse
    {
        if (! $request->session()->has('staff_wizard.step1')) {
            return redirect()->route('admin.staff.create.step1');
        }

        return view('admin.staff.wizard.step2', [
            'step1' => $request->session()->get('staff_wizard.step1', []),
            'data' => $request->session()->get('staff_wizard.step2', []),
        ]);
    }

    public function postStep2(Request $request): RedirectResponse
    {
        $staffType = (string) $request->session()->get('staff_wizard.step1.staff_type');

        $rules = $staffType === 'teacher'
            ? [
                'qualification' => 'required|string',
                'subject_specialization' => 'required|string',
                'experience_years' => 'nullable|integer|min:0',
            ]
            : [
                'department' => 'required|string',
                'designation' => 'required|string',
            ];

        $request->session()->put('staff_wizard.step2', $request->validate($rules));

        return redirect()->route('admin.staff.create.step3');
    }

    public function step3(Request $request): View|RedirectResponse
    {
        if (! $request->session()->has('staff_wizard.step2')) {
            return redirect()->route('admin.staff.create.step2');
        }

        return view('admin.staff.wizard.step3', [
            'data' => $request->session()->get('staff_wizard.step3', []),
        ]);
    }

    public function postStep3(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'role' => 'required|in:staff,sub_admin,invigilator',
            'password' => 'required|string|min:8|confirmed',
            'login_method' => 'required|in:password,otp',
            'two_factor' => 'boolean',
        ]);
        $validated['two_factor'] = $request->boolean('two_factor');
        unset($validated['password_confirmation']);

        $request->session()->put('staff_wizard.step3', $validated);

        return redirect()->route('admin.staff.create.review');
    }

    public function review(Request $request): View|RedirectResponse
    {
        if (! $request->session()->has('staff_wizard.step3')) {
            return redirect()->route('admin.staff.create.step3');
        }

        return view('admin.staff.wizard.review', [
            'wizardData' => $request->session()->get('staff_wizard', []),
        ]);
    }

    public function submit(Request $request): RedirectResponse
    {
        $wizard = $request->session()->get('staff_wizard', []);
        $step1 = is_array($wizard['step1'] ?? null) ? $wizard['step1'] : [];
        $step2 = is_array($wizard['step2'] ?? null) ? $wizard['step2'] : [];
        $step3 = is_array($wizard['step3'] ?? null) ? $wizard['step3'] : [];

        $professional = $step2;
        if (array_key_exists('experience_years', $professional) && $professional['experience_years'] !== '' && $professional['experience_years'] !== null) {
            $professional['experience_years'] = (int) $professional['experience_years'];
        }

        $payload = [
            'name' => (string) ($step1['name'] ?? ''),
            'email' => (string) ($step1['email'] ?? ''),
            'mobile' => (string) ($step1['mobile'] ?? ''),
            'staff_type' => (string) ($step1['staff_type'] ?? ''),
            'aadhaar_name' => $this->nullableString($step1['aadhaar_name'] ?? null),
            'aadhaar_number' => $this->nullableString($step1['aadhaar_number'] ?? null),
            'aadhaar_dob' => $this->nullableString($step1['aadhaar_dob'] ?? null),
            'aadhaar_gender' => $this->nullableString($step1['aadhaar_gender'] ?? null),
            'professional_details' => $professional,
            'role' => (string) ($step3['role'] ?? ''),
            'password' => (string) ($step3['password'] ?? ''),
            'login_method' => (string) ($step3['login_method'] ?? 'password'),
            'two_factor' => (bool) ($step3['two_factor'] ?? false),
        ];
        $photo = $this->nullableString($step1['photo'] ?? null);
        if ($photo !== null) {
            $payload['photo'] = $photo;
        }

        try {
            $this->bffPost($request, '/api/v1/staff-requests', $payload);
            $request->session()->forget(['staff_wizard', 'admin_staff_wizard']);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('admin.staff.index', ['tab' => 'requests'])
            ->with('success', 'Staff request submitted for verification.');
    }

    public function requestsIndex(Request $request): View
    {
        $status = (string) $request->query('status', 'all');

        try {
            $body = $this->bffGet($request, '/api/v1/staff-requests', array_filter([
                'search' => $request->query('search'),
                'status' => in_array($status, ['pending', 'approved', 'rejected'], true) ? $status : null,
                'page' => $request->query('page'),
                'per_page' => 20,
            ], fn ($v) => $v !== null && $v !== ''));

            return view('admin.staff.requests_index', [
                'requests' => $this->paginateFromBody($request, $body, 'data'),
                'status' => $status,
            ]);
        } catch (RuntimeException $e) {
            $this->flashBffError($request, $e);

            return view('admin.staff.requests_index', [
                'requests' => $this->emptyPaginator($request, 20),
                'status' => $status,
            ]);
        }
    }

    public function createStaffRequest(Request $request): View
    {
        $staffMembers = collect();
        $error = null;

        try {
            $body = $this->bffGet($request, '/api/v1/admin-requests/targets');
            $rows = $body['data'] ?? [];
            if (! is_array($rows)) {
                $rows = [];
            }
            $staffMembers = web_collect($rows);
        } catch (RuntimeException $e) {
            // Fallback: full staff list if targets endpoint is unavailable.
            try {
                $body = $this->bffGet($request, '/api/v1/staff', ['per_page' => 200]);
                $rows = $body['data'] ?? $body['staff'] ?? [];
                if (! is_array($rows)) {
                    $rows = [];
                }
                $staffMembers = web_collect($rows);
            } catch (RuntimeException $inner) {
                $this->flashBffError($request, $inner);
                $error = $inner->getMessage();
            }
        }

        return view('admin.staff.request_reset_block', [
            'staffMembers' => $staffMembers,
            'error' => $error,
        ]);
    }

    public function storeStaffRequest(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'user_id' => 'required|integer',
            'request_type' => 'required|in:block_user,unblock_user',
            'reason' => 'required|string|max:500',
        ]);

        try {
            $this->bffPost($request, '/api/v1/admin-requests', $validated);
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('admin.requests.staff.index')
            ->with('success', 'Request submitted successfully to Superadmin.');
    }

    private function nullableString(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $string = trim((string) $value);

        return $string === '' ? null : $string;
    }
}
