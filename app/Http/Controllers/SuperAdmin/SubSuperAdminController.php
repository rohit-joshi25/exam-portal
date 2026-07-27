<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Exceptions\AdminServiceException;
use App\Http\Controllers\Concerns\InteractsWithAdminService;
use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\SuperAdmin;
use App\Services\Admin\AdminServiceClient;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\Rule;

class SubSuperAdminController extends Controller
{
    use InteractsWithAdminService;

    public function __construct(
        private readonly AdminServiceClient $admins,
    ) {}

    public function index(Request $request)
    {
        try {
            $result = $this->admins->listSubSuperAdmins(
                $request->session()->get('superadmin_auth_token'),
                $request->session()->get('superadmin_refresh_token'),
            );
            $this->syncAdminServiceTokens($request, $result, 'superadmin');

            if (($result['status'] ?? 0) === 200 && ($result['body']['success'] ?? false)) {
                $items = $this->hydrateSubSuperAdmins($result['body']);
                $page = max(1, (int) $request->query('page', 1));
                $perPage = 10;
                $subSuperAdmins = new LengthAwarePaginator(
                    $items->forPage($page, $perPage)->values(),
                    $items->count(),
                    $perPage,
                    $page,
                    [
                        'path' => $request->url(),
                        'query' => $request->query(),
                    ],
                );

                return view('superadmin.sub-superadmins.index', compact('subSuperAdmins'));
            }

            $error = (string) ($result['body']['message'] ?? 'Unable to load sub-superadmins from admin-service.');
        } catch (AdminServiceException $e) {
            $error = $e->getMessage();
        }

        return view('superadmin.sub-superadmins.index', [
            'subSuperAdmins' => new LengthAwarePaginator([], 0, 10, 1, [
                'path' => $request->url(),
                'query' => $request->query(),
            ]),
        ])->with('error', $error);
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

        return $this->callAdminServiceMutation(
            $request,
            'superadmin',
            fn (string $token, string $refresh) => $this->admins->createSubSuperAdmin($token, $refresh, $payload),
            [201, 200],
            'superadmin.sub-superadmins.index',
            'Sub-superadmin created successfully.',
        );
    }

    public function edit(Request $request, SuperAdmin $subSuperAdmin)
    {
        try {
            $result = $this->admins->showSubSuperAdmin(
                $request->session()->get('superadmin_auth_token'),
                $request->session()->get('superadmin_refresh_token'),
                (int) $subSuperAdmin->id,
            );
            $this->syncAdminServiceTokens($request, $result, 'superadmin');

            if (($result['status'] ?? 0) === 200 && ($result['body']['success'] ?? false)) {
                $row = $result['body']['sub_superadmin'] ?? null;
                if (is_array($row)) {
                    $subSuperAdmin = (new SuperAdmin)->newFromBuilder($row);
                }
            } elseif (($result['status'] ?? 0) === 404) {
                abort(404);
            } else {
                return redirect()
                    ->route('superadmin.sub-superadmins.index')
                    ->with('error', (string) ($result['body']['message'] ?? 'Unable to load sub-superadmin from admin-service.'));
            }
        } catch (AdminServiceException $e) {
            return redirect()
                ->route('superadmin.sub-superadmins.index')
                ->with('error', $e->getMessage());
        }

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

        return $this->callAdminServiceMutation(
            $request,
            'superadmin',
            fn (string $token, string $refresh) => $this->admins->updateSubSuperAdmin($token, $refresh, (int) $subSuperAdmin->id, $payload),
            [200],
            'superadmin.sub-superadmins.index',
            'Sub-superadmin updated successfully.',
        );
    }
}
