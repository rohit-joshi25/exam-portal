<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Exceptions\AdminServiceException;
use App\Exceptions\IdentityServiceException;
use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\SuperAdmin;
use App\Services\Admin\AdminServiceClient;
use App\Services\Auth\IdentityAuthClient;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SubSuperAdminController extends Controller
{
    public function __construct(
        private readonly IdentityAuthClient $identity,
        private readonly AdminServiceClient $admins,
    ) {}

    public function index(Request $request)
    {
        if ($this->admins->isEnabled()) {
            try {
                $result = $this->admins->superAdminListSubSuperAdmins(
                    $request->session()->get('superadmin_auth_token'),
                    $request->session()->get('superadmin_refresh_token'),
                );
                $this->syncSuperAdminRefreshedTokens($request, $result);

                if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false)) {
                    $rows = collect($result['body']['data'] ?? [])->map(fn (array $row): SuperAdmin => $this->hydrateSubSuperAdmin($row));
                    $page = max(1, $request->integer('page', 1));
                    $perPage = 10;
                    $subSuperAdmins = new LengthAwarePaginator(
                        $rows->forPage($page, $perPage)->values(),
                        $rows->count(),
                        $perPage,
                        $page,
                        [
                            'path' => $request->url(),
                            'query' => $request->query(),
                        ],
                    );

                    return view('superadmin.sub-superadmins.index', compact('subSuperAdmins'));
                }

                Log::warning('SuperAdmin sub-superadmins list micro call failed, falling back to DB', [
                    'status' => $result['status'] ?? null,
                ]);
            } catch (AdminServiceException $e) {
                Log::warning('SuperAdmin sub-superadmins list micro unavailable, falling back to DB', [
                    'message' => $e->getMessage(),
                ]);
            }
        }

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

        if ($this->admins->isEnabled()) {
            try {
                $result = $this->admins->superAdminCreateSubSuperAdmin(
                    $request->session()->get('superadmin_auth_token'),
                    $request->session()->get('superadmin_refresh_token'),
                    [
                        'name' => $validated['name'],
                        'email' => $validated['email'],
                        'password' => $validated['password'],
                        'is_active' => $request->boolean('is_active', true),
                        'permissions' => $permissions,
                    ],
                );
                $this->syncSuperAdminRefreshedTokens($request, $result);

                if (($result['status'] ?? 500) === 201 && ($result['body']['success'] ?? false)) {
                    return redirect()
                        ->route('superadmin.sub-superadmins.index')
                        ->with('success', 'Sub-superadmin created successfully.');
                }

                $this->throwValidationFromMicroResult($result);
            } catch (AdminServiceException $e) {
                Log::warning('SuperAdmin create sub-superadmin micro unavailable, falling back', [
                    'message' => $e->getMessage(),
                ]);
            }
        }

        try {
            $result = $this->identity->superAdminCreateSubSuperAdmin(
                $request->session()->get('superadmin_auth_token'),
                $request->session()->get('superadmin_refresh_token'),
                [
                    'name' => $validated['name'],
                    'email' => $validated['email'],
                    'password' => $validated['password'],
                    'is_active' => $request->boolean('is_active', true),
                    'permissions' => $permissions,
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

        if ($this->admins->isEnabled()) {
            try {
                $result = $this->admins->superAdminShowSubSuperAdmin(
                    request()->session()->get('superadmin_auth_token'),
                    request()->session()->get('superadmin_refresh_token'),
                    (int) $subSuperAdmin->id,
                );
                $this->syncSuperAdminRefreshedTokens(request(), $result);

                if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false)) {
                    $subSuperAdmin = $this->hydrateSubSuperAdmin($result['body']['sub_superadmin'] ?? []);
                }
            } catch (AdminServiceException $e) {
                Log::warning('SuperAdmin show sub-superadmin micro unavailable, using route model', [
                    'message' => $e->getMessage(),
                ]);
            }
        }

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

        if ($this->admins->isEnabled()) {
            try {
                $payload = [
                    'name' => $validated['name'],
                    'email' => $validated['email'],
                    'is_active' => $request->boolean('is_active', false),
                    'permissions' => $permissions,
                ];
                if (! empty($validated['password'])) {
                    $payload['password'] = $validated['password'];
                }

                $result = $this->admins->superAdminUpdateSubSuperAdmin(
                    $request->session()->get('superadmin_auth_token'),
                    $request->session()->get('superadmin_refresh_token'),
                    (int) $subSuperAdmin->id,
                    $payload,
                );
                $this->syncSuperAdminRefreshedTokens($request, $result);

                if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false)) {
                    return redirect()
                        ->route('superadmin.sub-superadmins.index')
                        ->with('success', 'Sub-superadmin updated successfully.');
                }

                $this->throwValidationFromMicroResult($result);
            } catch (AdminServiceException $e) {
                Log::warning('SuperAdmin update sub-superadmin micro unavailable, falling back', [
                    'message' => $e->getMessage(),
                ]);
            }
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

            $this->syncSuperAdminRefreshedTokens($request, $result);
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

    /**
     * @param  array<string, mixed>  $row
     */
    private function hydrateSubSuperAdmin(array $row): SuperAdmin
    {
        $model = new SuperAdmin;
        unset($row['password']);
        $model->forceFill($row);
        $model->exists = true;

        return $model;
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
            'email' => $result['body']['message'] ?? 'Unable to save sub-superadmin.',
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
