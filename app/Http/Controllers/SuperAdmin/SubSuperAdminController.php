<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Exceptions\IdentityServiceException;
use App\Http\Controllers\Concerns\InteractsWithAdminService;
use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\SuperAdmin;
use App\Services\Admin\AdminServiceClient;
use App\Services\Auth\IdentityAuthClient;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SubSuperAdminController extends Controller
{
    use InteractsWithAdminService;

    public function __construct(
        private readonly IdentityAuthClient $identity,
        private readonly AdminServiceClient $admins,
    ) {}

    public function index()
    {
        $subSuperAdmins = SuperAdmin::query()
            ->where('role', SuperAdmin::ROLE_SUB_SUPERADMIN)
            ->latest()
            ->paginate(10);

        return view('superadmin.sub-superadmins.index', compact('subSuperAdmins'));
    }

    public function create()
    {
        $sections = Setting::superAdminSidebarSections();
        $defaultPermissions = Setting::defaultSuperAdminSidebarPermissions()[SuperAdmin::ROLE_SUB_SUPERADMIN] ?? [];

        return view('superadmin.sub-superadmins.create', compact('sections', 'defaultPermissions'));
    }

    public function store(Request $request)
    {
        $sections = array_keys(Setting::superAdminSidebarSections());

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:super_admins,email'],
            'password' => ['required', 'string', 'min:8'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $permissions = [];
        foreach ($sections as $section) {
            $permissions[$section] = $request->boolean("permissions.$section");
        }

        $payload = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'is_active' => $request->boolean('is_active', true),
            'permissions' => $permissions,
        ];

        $redirect = $this->tryAdminServiceMutation(
            $request,
            'superadmin',
            fn (string $token, string $refresh) => $this->admins->createSubSuperAdmin($token, $refresh, $payload),
            [201, 200],
            'superadmin.sub-superadmins.index',
            'Sub-superadmin created successfully.',
        );
        if ($redirect !== null) {
            return $redirect;
        }

        try {
            $result = $this->identity->superAdminCreateSubSuperAdmin(
                $request->session()->get('superadmin_auth_token'),
                $request->session()->get('superadmin_refresh_token'),
                $payload,
            );
        } catch (IdentityServiceException $e) {
            throw ValidationException::withMessages([
                'password' => 'Password service is temporarily unavailable. Please try again later.',
            ]);
        }

        $this->syncAdminServiceTokens($request, $result, 'superadmin');
        if (($result['status'] ?? 500) !== 201 || ! ($result['body']['success'] ?? false)) {
            throw ValidationException::withMessages([
                'email' => $result['body']['message'] ?? 'Unable to create sub-superadmin.',
            ]);
        }

        return redirect()
            ->route('superadmin.sub-superadmins.index')
            ->with('success', 'Sub-superadmin created successfully.');
    }

    public function edit(SuperAdmin $subSuperAdmin)
    {
        abort_unless($subSuperAdmin->isSubSuperAdmin(), 404);

        $sections = Setting::superAdminSidebarSections();

        return view('superadmin.sub-superadmins.edit', compact('subSuperAdmin', 'sections'));
    }

    public function update(Request $request, SuperAdmin $subSuperAdmin)
    {
        abort_unless($subSuperAdmin->isSubSuperAdmin(), 404);

        $sections = array_keys(Setting::superAdminSidebarSections());

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('super_admins', 'email')->ignore($subSuperAdmin->id)],
            'password' => ['nullable', 'string', 'min:8'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $permissions = [];
        foreach ($sections as $section) {
            $permissions[$section] = $request->boolean("permissions.$section");
        }

        $payload = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'] ?? null,
            'is_active' => $request->boolean('is_active', false),
            'permissions' => $permissions,
        ];

        $redirect = $this->tryAdminServiceMutation(
            $request,
            'superadmin',
            fn (string $token, string $refresh) => $this->admins->updateSubSuperAdmin($token, $refresh, (int) $subSuperAdmin->id, $payload),
            [200],
            'superadmin.sub-superadmins.index',
            'Sub-superadmin updated successfully.',
        );
        if ($redirect !== null) {
            return $redirect;
        }

        if (! empty($validated['password'])) {
            try {
                $result = $this->identity->superAdminResetSubSuperAdminPassword(
                    $request->session()->get('superadmin_auth_token'),
                    $request->session()->get('superadmin_refresh_token'),
                    (int) $subSuperAdmin->id,
                    (string) $validated['password'],
                );
            } catch (IdentityServiceException $e) {
                throw ValidationException::withMessages([
                    'password' => 'Password service is temporarily unavailable. Please try again later.',
                ]);
            }

            $this->syncAdminServiceTokens($request, $result, 'superadmin');
            if (($result['status'] ?? 500) !== 200 || ! ($result['body']['success'] ?? false)) {
                throw ValidationException::withMessages([
                    'password' => $result['body']['message'] ?? 'Unable to reset sub-superadmin password.',
                ]);
            }
        }

        $subSuperAdmin->name = $validated['name'];
        $subSuperAdmin->email = $validated['email'];
        $subSuperAdmin->is_active = $request->boolean('is_active', false);
        $subSuperAdmin->assignSectionPermissions($permissions);
        $subSuperAdmin->save();

        return redirect()
            ->route('superadmin.sub-superadmins.index')
            ->with('success', 'Sub-superadmin updated successfully.');
    }
}
