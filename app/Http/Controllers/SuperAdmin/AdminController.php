<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Exceptions\AdminServiceException;
use App\Exceptions\IdentityServiceException;
use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\School;
use App\Services\Admin\AdminServiceClient;
use App\Services\AdminWelcomeNotificationService;
use App\Services\Auth\IdentityAuthClient;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class AdminController extends Controller
{
    public function __construct(
        private readonly IdentityAuthClient $identity,
        private readonly AdminServiceClient $admins,
        private readonly AdminWelcomeNotificationService $adminWelcome,
    ) {}

    public function index(Request $request)
    {
        $schools = School::orderBy('name')->get();
        $counts = [
            'total' => Admin::query()->whereIn('role', ['school_admin', 'sub_admin', 'invigilator', 'staff'])->count(),
            'active' => Admin::query()->where('status', 'active')->whereIn('role', ['school_admin', 'sub_admin', 'invigilator', 'staff'])->count(),
            'blocked' => Admin::query()->where('status', 'blocked')->whereIn('role', ['school_admin', 'sub_admin', 'invigilator', 'staff'])->count(),
            'pending' => Admin::query()->where('status', 'pending')->whereIn('role', ['school_admin', 'sub_admin', 'invigilator', 'staff'])->count(),
            'school_admin' => Admin::query()->where('role', 'school_admin')->count(),
            'sub_admin' => Admin::query()->where('role', 'sub_admin')->count(),
            'staff' => Admin::query()->where('role', 'staff')->count(),
            'invigilator' => Admin::query()->where('role', 'invigilator')->count(),
        ];

        if ($this->admins->isEnabled()) {
            try {
                $query = array_filter([
                    'search' => $request->input('search'),
                    'role' => $request->input('role'),
                    'school_id' => $request->input('school_id'),
                    'status' => $request->input('status'),
                    'per_page' => 15,
                    'page' => $request->integer('page', 1),
                ], fn ($v) => $v !== null && $v !== '');

                $result = $this->admins->superAdminListAdmins(
                    $request->session()->get('superadmin_auth_token'),
                    $request->session()->get('superadmin_refresh_token'),
                    $query,
                );
                $this->syncSuperAdminRefreshedTokens($request, $result);

                if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false)) {
                    $admins = $this->hydrateAdminPaginator($request, $result['body']);

                    return view('superadmin.admin.index', compact('admins', 'schools', 'counts'));
                }

                Log::warning('SuperAdmin admin list micro call failed, falling back to DB', [
                    'status' => $result['status'] ?? null,
                    'message' => $result['body']['message'] ?? null,
                ]);
            } catch (AdminServiceException $e) {
                Log::warning('SuperAdmin admin list micro unavailable, falling back to DB', [
                    'message' => $e->getMessage(),
                ]);
            }
        }

        $query = Admin::with('school')
            ->whereIn('role', ['school_admin', 'sub_admin', 'invigilator', 'staff']);

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', '%'.$request->search.'%')
                    ->orWhere('email', 'like', '%'.$request->search.'%')
                    ->orWhere('mobile', 'like', '%'.$request->search.'%');
            });
        }

        if ($request->filled('role')) {
            $query->where('role', $request->role);
        }

        if ($request->filled('school_id')) {
            $query->where('school_id', $request->school_id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $admins = $query->latest()->paginate(15)->withQueryString();

        return view('superadmin.admin.index', compact('admins', 'schools', 'counts'));
    }

    public function create()
    {
        $schools = School::where('status', 'active')->get();

        return view('superadmin.admin.create', compact('schools'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:admins,email',
            'mobile' => 'nullable|string|max:15',
            'password' => 'required|string|min:8',
            'role' => 'required|in:superadmin,school_admin,sub_admin,invigilator,staff',
            'school_id' => 'nullable|exists:schools,id',
            'status' => 'required|in:active,blocked,pending',
            'login_method' => 'required|in:password,otp',
            'two_factor' => 'boolean',
        ]);

        $rawPassword = $validated['password'];
        $validated['two_factor'] = $request->has('two_factor');

        if ($this->admins->isEnabled() && $validated['role'] !== 'superadmin') {
            try {
                $payload = [
                    'name' => $validated['name'],
                    'email' => $validated['email'],
                    'mobile' => $validated['mobile'] ?? null,
                    'password' => $rawPassword,
                    'role' => $validated['role'],
                    'school_id' => $validated['school_id'] ?? null,
                    'status' => $validated['status'],
                    'login_method' => $validated['login_method'],
                    'two_factor' => $validated['two_factor'],
                ];

                $result = $this->admins->superAdminCreateAdmin(
                    $request->session()->get('superadmin_auth_token'),
                    $request->session()->get('superadmin_refresh_token'),
                    $payload,
                );
                $this->syncSuperAdminRefreshedTokens($request, $result);

                if (($result['status'] ?? 500) === 201 && ($result['body']['success'] ?? false)) {
                    $admin = $this->hydrateAdmin($result['body']['admin'] ?? []);
                    if ($request->filled('school_id')) {
                        $school = School::find($request->school_id);
                        if ($school) {
                            $this->adminWelcome->send($admin, $school, $rawPassword);
                        }
                    }

                    return redirect()->route('superadmin.admins.index')->with('success', 'Admin created successfully');
                }

                $this->throwValidationFromMicroResult($result);
            } catch (AdminServiceException $e) {
                Log::warning('SuperAdmin create admin micro unavailable, falling back', [
                    'message' => $e->getMessage(),
                ]);
            }
        }

        unset($validated['password']);

        try {
            $result = $this->identity->superAdminCreateAdmin(
                $request->session()->get('superadmin_auth_token'),
                $request->session()->get('superadmin_refresh_token'),
                [
                    'name' => $validated['name'],
                    'email' => $validated['email'],
                    'mobile' => $validated['mobile'] ?? null,
                    'password' => $rawPassword,
                    'role' => $validated['role'],
                    'school_id' => $validated['school_id'] ?? null,
                    'status' => $validated['status'],
                ],
            );
        } catch (IdentityServiceException $e) {
            throw ValidationException::withMessages([
                'password' => 'Password service is temporarily unavailable. Please try again later.',
            ]);
        }

        $this->syncSuperAdminRefreshedTokens($request, $result);
        if (($result['status'] ?? 500) !== 201 || ! ($result['body']['success'] ?? false)) {
            throw ValidationException::withMessages([
                'email' => $result['body']['message'] ?? 'Unable to create admin.',
            ]);
        }

        $admin = Admin::findOrFail((int) ($result['body']['id'] ?? 0));
        $admin->update([
            'login_method' => $validated['login_method'] ?? $admin->login_method,
            'two_factor' => $validated['two_factor'],
        ]);

        if ($request->filled('school_id')) {
            $school = School::find($request->school_id);
            if ($school) {
                $this->adminWelcome->send($admin, $school, $rawPassword);
            }
        }

        return redirect()->route('superadmin.admins.index')->with('success', 'Admin created successfully');
    }

    public function show($id)
    {
        if ($this->admins->isEnabled()) {
            try {
                $result = $this->admins->superAdminShowAdmin(
                    request()->session()->get('superadmin_auth_token'),
                    request()->session()->get('superadmin_refresh_token'),
                    (int) $id,
                );
                $this->syncSuperAdminRefreshedTokens(request(), $result);

                if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false) && ! empty($result['body']['admin'])) {
                    $admin = $this->hydrateAdmin($result['body']['admin']);

                    return view('superadmin.admin.show', compact('admin'));
                }

                if (($result['status'] ?? 500) === 404) {
                    // Fall through — local row may still exist.
                }
            } catch (AdminServiceException $e) {
                Log::warning('SuperAdmin show admin micro unavailable, falling back to DB', [
                    'message' => $e->getMessage(),
                ]);
            }
        }

        $admin = Admin::with('school')->findOrFail($id);

        return view('superadmin.admin.show', compact('admin'));
    }

    public function edit($id)
    {
        if ($this->admins->isEnabled()) {
            try {
                $result = $this->admins->superAdminShowAdmin(
                    request()->session()->get('superadmin_auth_token'),
                    request()->session()->get('superadmin_refresh_token'),
                    (int) $id,
                );
                $this->syncSuperAdminRefreshedTokens(request(), $result);

                if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false)) {
                    $admin = $this->hydrateAdmin($result['body']['admin'] ?? []);
                    $schools = School::where('status', 'active')->get();

                    return view('superadmin.admin.edit', compact('admin', 'schools'));
                }

                if (($result['status'] ?? 500) === 404) {
                    abort(404);
                }
            } catch (AdminServiceException $e) {
                Log::warning('SuperAdmin show admin micro unavailable, falling back to DB', [
                    'message' => $e->getMessage(),
                ]);
            }
        }

        $admin = Admin::findOrFail($id);
        $schools = School::where('status', 'active')->get();

        return view('superadmin.admin.edit', compact('admin', 'schools'));
    }

    public function toggleStatus(Request $request, $id)
    {
        $admin = Admin::findOrFail($id);
        $newStatus = $admin->status === 'blocked' ? 'active' : 'blocked';

        if ($this->admins->isEnabled() && $admin->role !== 'superadmin') {
            try {
                $result = $this->admins->superAdminUpdateAdmin(
                    $request->session()->get('superadmin_auth_token'),
                    $request->session()->get('superadmin_refresh_token'),
                    (int) $id,
                    [
                        'name' => $admin->name,
                        'email' => $admin->email,
                        'mobile' => $admin->mobile,
                        'role' => $admin->role,
                        'school_id' => $admin->school_id,
                        'status' => $newStatus,
                        'login_method' => $admin->login_method ?? 'password',
                        'two_factor' => (bool) $admin->two_factor,
                    ],
                );
                $this->syncSuperAdminRefreshedTokens($request, $result);

                if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false)) {
                    return back()->with('success', $newStatus === 'blocked' ? 'Account blocked.' : 'Account unblocked.');
                }

                return back()->with('error', $result['body']['message'] ?? 'Unable to update account status.');
            } catch (AdminServiceException $e) {
                Log::warning('SuperAdmin toggle admin status micro unavailable, falling back', [
                    'message' => $e->getMessage(),
                ]);
            }
        }

        $admin->update(['status' => $newStatus]);

        return back()->with('success', $newStatus === 'blocked' ? 'Account blocked.' : 'Account unblocked.');
    }

    public function update(Request $request, $id)
    {
        $admin = Admin::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:admins,email,'.$admin->id,
            'mobile' => 'nullable|string|max:15',
            'password' => 'nullable|string|min:8',
            'role' => 'required|in:superadmin,school_admin,sub_admin,invigilator,staff',
            'school_id' => 'nullable|exists:schools,id',
            'status' => 'required|in:active,blocked,pending',
            'login_method' => 'required|in:password,otp',
            'two_factor' => 'boolean',
        ]);

        $validated['two_factor'] = $request->has('two_factor');

        if ($this->admins->isEnabled() && $validated['role'] !== 'superadmin') {
            try {
                $payload = [
                    'name' => $validated['name'],
                    'email' => $validated['email'],
                    'mobile' => $validated['mobile'] ?? null,
                    'role' => $validated['role'],
                    'school_id' => $validated['school_id'] ?? null,
                    'status' => $validated['status'],
                    'login_method' => $validated['login_method'],
                    'two_factor' => $validated['two_factor'],
                ];
                if (! empty($validated['password'])) {
                    $payload['password'] = $validated['password'];
                }

                $result = $this->admins->superAdminUpdateAdmin(
                    $request->session()->get('superadmin_auth_token'),
                    $request->session()->get('superadmin_refresh_token'),
                    (int) $id,
                    $payload,
                );
                $this->syncSuperAdminRefreshedTokens($request, $result);

                if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false)) {
                    return redirect()->route('superadmin.admins.index')->with('success', 'Admin updated successfully');
                }

                $this->throwValidationFromMicroResult($result);
            } catch (AdminServiceException $e) {
                Log::warning('SuperAdmin update admin micro unavailable, falling back', [
                    'message' => $e->getMessage(),
                ]);
            }
        }

        if (! empty($validated['password'])) {
            try {
                $result = $this->identity->superAdminResetAdminPassword(
                    $request->session()->get('superadmin_auth_token'),
                    $request->session()->get('superadmin_refresh_token'),
                    (int) $admin->id,
                    (string) $validated['password'],
                );
            } catch (IdentityServiceException $e) {
                throw ValidationException::withMessages([
                    'password' => 'Password service is temporarily unavailable. Please try again later.',
                ]);
            }

            $this->syncSuperAdminRefreshedTokens($request, $result);
            if (($result['status'] ?? 500) !== 200 || ! ($result['body']['success'] ?? false)) {
                throw ValidationException::withMessages([
                    'password' => $result['body']['message'] ?? 'Unable to reset admin password.',
                ]);
            }
        }

        unset($validated['password']);
        $admin->update($validated);

        return redirect()->route('superadmin.admins.index')->with('success', 'Admin updated successfully');
    }

    public function storeSchoolAdmin(Request $request, $schoolId)
    {
        $school = School::findOrFail($schoolId);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:admins,email',
            'mobile' => 'nullable|string|max:15',
            'password' => 'required|string|min:8',
            'role' => 'required|in:school_admin,sub_admin,invigilator,staff',
            'status' => 'required|in:active,blocked,pending',
            'aadhaar_number' => 'nullable|string',
            'aadhaar_name' => 'nullable|string',
            'aadhaar_dob' => 'nullable|date',
            'aadhaar_gender' => 'nullable|in:male,female,other',
            'login_method' => 'required|in:password,otp',
        ]);

        $rawPassword = $validated['password'];

        if ($this->admins->isEnabled()) {
            try {
                $payload = $validated;
                $result = $this->admins->superAdminCreateInstitutionAdmin(
                    $request->session()->get('superadmin_auth_token'),
                    $request->session()->get('superadmin_refresh_token'),
                    (int) $schoolId,
                    $payload,
                );
                $this->syncSuperAdminRefreshedTokens($request, $result);

                if (($result['status'] ?? 500) === 201 && ($result['body']['success'] ?? false)) {
                    $admin = $this->hydrateAdmin($result['body']['admin'] ?? []);
                    $this->adminWelcome->send($admin, $school, $rawPassword);

                    return redirect()->route('superadmin.schools.index')->with('success', 'School Admin Created Successfully');
                }

                $this->throwValidationFromMicroResult($result);
            } catch (AdminServiceException $e) {
                Log::warning('SuperAdmin create institution admin micro unavailable, falling back', [
                    'message' => $e->getMessage(),
                ]);
            }
        }

        unset($validated['password']);
        $validated['school_id'] = $school->id;

        try {
            $result = $this->identity->superAdminCreateAdmin(
                $request->session()->get('superadmin_auth_token'),
                $request->session()->get('superadmin_refresh_token'),
                [
                    'name' => $validated['name'],
                    'email' => $validated['email'],
                    'mobile' => $validated['mobile'] ?? null,
                    'password' => $rawPassword,
                    'role' => $validated['role'],
                    'school_id' => $validated['school_id'],
                    'status' => $validated['status'],
                ],
            );
        } catch (IdentityServiceException $e) {
            throw ValidationException::withMessages([
                'password' => 'Password service is temporarily unavailable. Please try again later.',
            ]);
        }

        $this->syncSuperAdminRefreshedTokens($request, $result);
        if (($result['status'] ?? 500) !== 201 || ! ($result['body']['success'] ?? false)) {
            throw ValidationException::withMessages([
                'email' => $result['body']['message'] ?? 'Unable to create institution admin.',
            ]);
        }

        $admin = Admin::findOrFail((int) ($result['body']['id'] ?? 0));
        $admin->update([
            'aadhaar_number' => $validated['aadhaar_number'] ?? null,
            'aadhaar_name' => $validated['aadhaar_name'] ?? null,
            'aadhaar_dob' => $validated['aadhaar_dob'] ?? null,
            'aadhaar_gender' => $validated['aadhaar_gender'] ?? null,
            'login_method' => $validated['login_method'],
        ]);

        $this->adminWelcome->send($admin, $school, $rawPassword);

        return redirect()->route('superadmin.schools.index')->with('success', 'School Admin Created Successfully');
    }

    public function updateSchoolAdmin(Request $request, $schoolId, $adminId)
    {
        $admin = Admin::where('school_id', $schoolId)->findOrFail($adminId);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:admins,email,'.$admin->id,
            'mobile' => 'nullable|string|max:15',
            'password' => 'nullable|string|min:8',
            'role' => 'required|in:school_admin,sub_admin,invigilator,staff',
            'status' => 'required|in:active,blocked,pending',
            'aadhaar_number' => 'nullable|string',
            'aadhaar_name' => 'nullable|string',
            'aadhaar_dob' => 'nullable|date',
            'aadhaar_gender' => 'nullable|in:male,female,other',
            'login_method' => 'required|in:password,otp',
        ]);

        if ($this->admins->isEnabled()) {
            try {
                $payload = $validated;
                if (empty($payload['password'])) {
                    unset($payload['password']);
                }

                $result = $this->admins->superAdminUpdateInstitutionAdmin(
                    $request->session()->get('superadmin_auth_token'),
                    $request->session()->get('superadmin_refresh_token'),
                    (int) $schoolId,
                    (int) $adminId,
                    $payload,
                );
                $this->syncSuperAdminRefreshedTokens($request, $result);

                if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false)) {
                    return redirect()->route('superadmin.schools.index')->with('success', 'School Admin Updated Successfully');
                }

                $this->throwValidationFromMicroResult($result);
            } catch (AdminServiceException $e) {
                Log::warning('SuperAdmin update institution admin micro unavailable, falling back', [
                    'message' => $e->getMessage(),
                ]);
            }
        }

        if (! empty($validated['password'])) {
            try {
                $result = $this->identity->superAdminResetAdminPassword(
                    $request->session()->get('superadmin_auth_token'),
                    $request->session()->get('superadmin_refresh_token'),
                    (int) $admin->id,
                    (string) $validated['password'],
                );
            } catch (IdentityServiceException $e) {
                throw ValidationException::withMessages([
                    'password' => 'Password service is temporarily unavailable. Please try again later.',
                ]);
            }

            $this->syncSuperAdminRefreshedTokens($request, $result);
            if (($result['status'] ?? 500) !== 200 || ! ($result['body']['success'] ?? false)) {
                throw ValidationException::withMessages([
                    'password' => $result['body']['message'] ?? 'Unable to reset admin password.',
                ]);
            }
        }

        unset($validated['password']);
        $admin->update($validated);

        return redirect()->route('superadmin.schools.index')->with('success', 'School Admin Updated Successfully');
    }

    /**
     * @param  array<string, mixed>  $body
     */
    private function hydrateAdminPaginator(Request $request, array $body): LengthAwarePaginator
    {
        $rows = $body['data'] ?? [];
        $meta = $body['meta'] ?? [];
        $items = collect($rows)->map(fn (array $row): Admin => $this->hydrateAdmin($row));

        return new LengthAwarePaginator(
            $items,
            (int) ($meta['total'] ?? $items->count()),
            (int) ($meta['per_page'] ?? 10),
            (int) ($meta['current_page'] ?? 1),
            [
                'path' => $request->url(),
                'query' => $request->query(),
            ],
        );
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function hydrateAdmin(array $row): Admin
    {
        $admin = new Admin;
        $schoolRow = $row['school'] ?? null;
        unset($row['school'], $row['password']);
        $admin->forceFill($row);
        $admin->exists = true;

        if (is_array($schoolRow) && $schoolRow !== []) {
            $school = new School;
            $school->forceFill($schoolRow);
            $school->exists = true;
            $admin->setRelation('school', $school);
        }

        return $admin;
    }

    /**
     * @param  array{status:int,body:array<string,mixed>}  $result
     */
    private function throwValidationFromMicroResult(array $result): void
    {
        $errors = $result['body']['errors'] ?? [];
        if (is_array($errors) && $errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        throw ValidationException::withMessages([
            'email' => $result['body']['message'] ?? 'Unable to save admin.',
        ]);
    }

    /**
     * @param  array{refreshed_token?:string,refreshed_refresh_token?:string}  $result
     */
    private function syncSuperAdminRefreshedTokens(Request $request, array $result): void
    {
        if (! empty($result['refreshed_token'])) {
            $request->session()->put('superadmin_auth_token', $result['refreshed_token']);
        }
        if (! empty($result['refreshed_refresh_token'])) {
            $request->session()->put('superadmin_refresh_token', $result['refreshed_refresh_token']);
        }
    }
}
