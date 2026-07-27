<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Exceptions\AdminServiceException;
use App\Http\Controllers\Concerns\InteractsWithAdminService;
use App\Http\Controllers\Controller;
use App\Mail\SchoolAdminCreated;
use App\Models\Admin;
use App\Models\School;
use App\Services\Admin\AdminServiceClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

class AdminController extends Controller
{
    use InteractsWithAdminService;

    public function __construct(
        private readonly AdminServiceClient $admins,
    ) {}

    public function index(Request $request)
    {
        $schools = School::orderBy('name')->get();
        $query = array_filter([
            'search' => $request->query('search'),
            'role' => $request->query('role'),
            'school_id' => $request->query('school_id'),
            'page' => $request->query('page'),
            'per_page' => 10,
        ], fn ($value) => $value !== null && $value !== '');

        try {
            $result = $this->admins->listAdmins(
                $request->session()->get('superadmin_auth_token'),
                $request->session()->get('superadmin_refresh_token'),
                $query,
            );
            $this->syncAdminServiceTokens($request, $result, 'superadmin');

            if (($result['status'] ?? 0) === 200 && ($result['body']['success'] ?? false)) {
                $admins = $this->hydrateAdminPaginator($request, $result['body'], 10);

                return view('superadmin.admin.index', compact('admins', 'schools'));
            }

            $status = (int) ($result['status'] ?? 0);
            $error = (string) ($result['body']['message'] ?? 'Unable to load admins from admin-service (HTTP '.$status.').');
        } catch (AdminServiceException $e) {
            $error = $e->getMessage();
        }

        return view('superadmin.admin.index', [
            'admins' => $this->emptyAdminPaginator($request, 10),
            'schools' => $schools,
        ])->with('error', $error);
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

        $payload = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'mobile' => $validated['mobile'] ?? null,
            'password' => $rawPassword,
            'role' => $validated['role'] === 'superadmin' ? 'school_admin' : $validated['role'],
            'school_id' => $validated['school_id'] ?? null,
            'status' => $validated['status'],
            'login_method' => $validated['login_method'],
            'two_factor' => $validated['two_factor'],
        ];

        $redirect = $this->callAdminServiceMutation(
            $request,
            'superadmin',
            fn (string $token, string $refresh) => $this->admins->createAdmin($token, $refresh, $payload),
            [201, 200],
            'superadmin.admins.index',
            'Admin created successfully',
        );

        if ($request->filled('school_id')) {
            $admin = Admin::where('email', $validated['email'])->first();
            if ($admin) {
                Mail::to($admin->email)->send(new SchoolAdminCreated($admin, School::find($request->school_id), $rawPassword));
            }
        }

        return $redirect;
    }

    public function edit(Request $request, $id)
    {
        $schools = School::where('status', 'active')->get();

        try {
            $result = $this->admins->showAdmin(
                $request->session()->get('superadmin_auth_token'),
                $request->session()->get('superadmin_refresh_token'),
                (int) $id,
            );
            $this->syncAdminServiceTokens($request, $result, 'superadmin');

            if (($result['status'] ?? 0) === 200 && ($result['body']['success'] ?? false)) {
                $row = $result['body']['admin'] ?? null;
                if (is_array($row)) {
                    $admin = $this->hydrateAdminModel($row);

                    return view('superadmin.admin.edit', compact('admin', 'schools'));
                }
            }

            if (($result['status'] ?? 0) === 404) {
                abort(404);
            }

            return redirect()
                ->route('superadmin.admins.index')
                ->with('error', (string) ($result['body']['message'] ?? 'Unable to load admin from admin-service.'));
        } catch (AdminServiceException $e) {
            return redirect()
                ->route('superadmin.admins.index')
                ->with('error', $e->getMessage());
        }
    }

    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:admins,email,'.$id,
            'mobile' => 'nullable|string|max:15',
            'password' => 'nullable|string|min:8',
            'role' => 'required|in:superadmin,school_admin,sub_admin,invigilator,staff',
            'school_id' => 'nullable|exists:schools,id',
            'status' => 'required|in:active,blocked,pending',
            'login_method' => 'required|in:password,otp',
            'two_factor' => 'boolean',
        ]);

        $validated['two_factor'] = $request->has('two_factor');
        $payload = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'mobile' => $validated['mobile'] ?? null,
            'password' => $validated['password'] ?? null,
            'role' => $validated['role'] === 'superadmin' ? 'school_admin' : $validated['role'],
            'school_id' => $validated['school_id'] ?? null,
            'status' => $validated['status'],
            'login_method' => $validated['login_method'],
            'two_factor' => $validated['two_factor'],
        ];

        return $this->callAdminServiceMutation(
            $request,
            'superadmin',
            fn (string $token, string $refresh) => $this->admins->updateAdmin($token, $refresh, (int) $id, $payload),
            [200],
            'superadmin.admins.index',
            'Admin updated successfully',
        );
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
        $payload = array_merge($validated, [
            'two_factor' => false,
        ]);

        $redirect = $this->callAdminServiceMutation(
            $request,
            'superadmin',
            fn (string $token, string $refresh) => $this->admins->createSchoolAdmin($token, $refresh, (int) $schoolId, $payload),
            [201, 200],
            'superadmin.schools.index',
            'School Admin Created Successfully',
        );

        $admin = Admin::where('email', $validated['email'])->first();
        if ($admin) {
            Mail::to($admin->email)->send(new SchoolAdminCreated($admin, $school, $rawPassword));
        }

        return $redirect;
    }

    public function updateSchoolAdmin(Request $request, $schoolId, $adminId)
    {
        School::findOrFail($schoolId);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:admins,email,'.$adminId,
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

        $payload = array_merge($validated, ['two_factor' => false]);

        return $this->callAdminServiceMutation(
            $request,
            'superadmin',
            fn (string $token, string $refresh) => $this->admins->updateSchoolAdmin($token, $refresh, (int) $schoolId, (int) $adminId, $payload),
            [200],
            'superadmin.schools.index',
            'School Admin Updated Successfully',
        );
    }
}
