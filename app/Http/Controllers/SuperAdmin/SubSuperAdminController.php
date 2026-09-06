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
use Illuminate\Support\Collection;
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
        $sections = Setting::superAdminSidebarSections();
        $rows = $this->fetchAllSubSuperAdmins($request);

        if ($request->filled('search')) {
            $search = mb_strtolower($request->string('search')->toString());
            $rows = $rows->filter(function (SuperAdmin $admin) use ($search) {
                return str_contains(mb_strtolower((string) $admin->name), $search)
                    || str_contains(mb_strtolower((string) $admin->email), $search);
            })->values();
        }

        if ($request->filled('status')) {
            $wantActive = $request->string('status')->toString() === 'active';
            $rows = $rows->filter(fn (SuperAdmin $admin) => (bool) $admin->is_active === $wantActive)->values();
        }

        $summary = [
            'total' => $rows->count(),
            'active' => $rows->where('is_active', true)->count(),
            'inactive' => $rows->where('is_active', false)->count(),
            'with_live_monitoring' => $rows->filter(fn (SuperAdmin $a) => $a->canAccessSection('live_monitoring'))->count(),
            'sections' => count($sections),
        ];

        $page = max(1, $request->integer('page', 1));
        $perPage = 15;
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

        return view('superadmin.sub-superadmins.index', compact('subSuperAdmins', 'summary', 'sections'));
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

    public function show(Request $request, SuperAdmin $subSuperAdmin)
    {
        abort_unless($subSuperAdmin->isSubSuperAdmin(), 404);

        $subSuperAdmin = $this->resolveSubSuperAdmin($request, $subSuperAdmin);
        $sections = Setting::superAdminSidebarSections();
        $enabled = collect($sections)
            ->filter(fn ($label, $key) => $subSuperAdmin->canAccessSection($key))
            ->all();

        return view('superadmin.sub-superadmins.show', compact('subSuperAdmin', 'sections', 'enabled'));
    }

    public function edit(Request $request, SuperAdmin $subSuperAdmin)
    {
        abort_unless($subSuperAdmin->isSubSuperAdmin(), 404);

        $subSuperAdmin = $this->resolveSubSuperAdmin($request, $subSuperAdmin);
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
                        ->route('superadmin.sub-superadmins.show', $subSuperAdmin)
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
            ->route('superadmin.sub-superadmins.show', $subSuperAdmin)
            ->with('success', 'Sub-superadmin updated successfully.');
    }

    public function toggleStatus(Request $request, SuperAdmin $subSuperAdmin)
    {
        abort_unless($subSuperAdmin->isSubSuperAdmin(), 404);

        $next = ! (bool) $subSuperAdmin->is_active;

        if ($this->admins->isEnabled()) {
            try {
                $result = $this->admins->superAdminUpdateSubSuperAdmin(
                    $request->session()->get('superadmin_auth_token'),
                    $request->session()->get('superadmin_refresh_token'),
                    (int) $subSuperAdmin->id,
                    [
                        'name' => $subSuperAdmin->name,
                        'email' => $subSuperAdmin->email,
                        'is_active' => $next,
                        'permissions' => is_array($subSuperAdmin->permissions) ? $subSuperAdmin->permissions : [],
                    ],
                );
                $this->syncSuperAdminRefreshedTokens($request, $result);

                if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false)) {
                    return back()->with('success', $next ? 'Sub-superadmin activated.' : 'Sub-superadmin deactivated.');
                }
            } catch (AdminServiceException $e) {
                Log::warning('SuperAdmin toggle sub-superadmin micro unavailable, falling back', [
                    'message' => $e->getMessage(),
                ]);
            }
        }

        $subSuperAdmin->is_active = $next;
        $subSuperAdmin->save();

        return back()->with('success', $next ? 'Sub-superadmin activated.' : 'Sub-superadmin deactivated.');
    }

    private function sessionToken(Request $request, string $key): ?string
    {
        if (! $request->hasSession()) {
            return null;
        }

        $value = $request->session()->get($key);

        return is_string($value) && $value !== '' ? $value : null;
    }

    /**
     * @return Collection<int, SuperAdmin>
     */
    private function fetchAllSubSuperAdmins(Request $request): Collection
    {
        if ($this->admins->isEnabled()) {
            try {
                $result = $this->admins->superAdminListSubSuperAdmins(
                    $this->sessionToken($request, 'superadmin_auth_token'),
                    $this->sessionToken($request, 'superadmin_refresh_token'),
                );
                $this->syncSuperAdminRefreshedTokens($request, $result);

                if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false)) {
                    return collect($result['body']['data'] ?? [])
                        ->map(fn (array $row): SuperAdmin => $this->hydrateSubSuperAdmin($row))
                        ->values();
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

        return SuperAdmin::query()
            ->where('role', SuperAdmin::ROLE_SUB_SUPERADMIN)
            ->latest()
            ->get();
    }

    private function resolveSubSuperAdmin(Request $request, SuperAdmin $subSuperAdmin): SuperAdmin
    {
        if (! $this->admins->isEnabled()) {
            return $subSuperAdmin;
        }

        try {
            $result = $this->admins->superAdminShowSubSuperAdmin(
                $this->sessionToken($request, 'superadmin_auth_token'),
                $this->sessionToken($request, 'superadmin_refresh_token'),
                (int) $subSuperAdmin->id,
            );
            $this->syncSuperAdminRefreshedTokens($request, $result);

            if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false)) {
                return $this->hydrateSubSuperAdmin($result['body']['sub_superadmin'] ?? []);
            }
        } catch (AdminServiceException $e) {
            Log::warning('SuperAdmin show sub-superadmin micro unavailable, using route model', [
                'message' => $e->getMessage(),
            ]);
        }

        return $subSuperAdmin;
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
        if (! $request->hasSession()) {
            return;
        }
        if (! empty($result['refreshed_token'])) {
            $request->session()->put('superadmin_auth_token', $result['refreshed_token']);
        }
        if (! empty($result['refreshed_refresh_token'])) {
            $request->session()->put('superadmin_refresh_token', $result['refreshed_refresh_token']);
        }
    }
}
