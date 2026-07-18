<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SuperAdmin;
use App\Services\IdentityClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SubSuperAdminController extends Controller
{
    public function __construct(private readonly IdentityClient $identity) {}

    public function index(): JsonResponse
    {
        $items = SuperAdmin::query()
            ->where('role', SuperAdmin::ROLE_SUB_SUPERADMIN)
            ->latest()
            ->get();

        return response()->json([
            'success' => true,
            'data' => $items,
        ]);
    }

    public function show(SuperAdmin $subSuperAdmin): JsonResponse
    {
        abort_unless($subSuperAdmin->role === SuperAdmin::ROLE_SUB_SUPERADMIN, 404);

        return response()->json([
            'success' => true,
            'sub_superadmin' => $subSuperAdmin,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:super_admins,email',
            'password' => 'required|string|min:8',
            'is_active' => 'nullable|boolean',
            'permissions' => 'nullable|array',
            'permissions.*' => 'boolean',
        ]);

        $result = $this->identity->createSubSuperAdmin($this->bearerToken($request), [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'is_active' => (bool) ($validated['is_active'] ?? true),
            'permissions' => $validated['permissions'] ?? [],
        ]);

        if (($result['body']['success'] ?? false) !== true) {
            return response()->json($result['body'], $result['status'] >= 400 ? $result['status'] : 422);
        }

        $id = (int) ($result['body']['id'] ?? $result['body']['sub_superadmin']['id'] ?? 0);
        $row = SuperAdmin::query()->findOrFail($id);

        if (isset($validated['permissions'])) {
            $row->permissions = $validated['permissions'];
            $row->save();
        }

        return response()->json([
            'success' => true,
            'sub_superadmin' => $row->fresh(),
        ], 201);
    }

    public function update(Request $request, SuperAdmin $subSuperAdmin): JsonResponse
    {
        abort_unless($subSuperAdmin->role === SuperAdmin::ROLE_SUB_SUPERADMIN, 404);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('super_admins', 'email')->ignore($subSuperAdmin->id),
            ],
            'password' => 'nullable|string|min:8',
            'is_active' => 'nullable|boolean',
            'permissions' => 'nullable|array',
            'permissions.*' => 'boolean',
        ]);

        if (! empty($validated['password'])) {
            $result = $this->identity->resetSubSuperAdminPassword(
                $this->bearerToken($request),
                $subSuperAdmin->id,
                $validated['password']
            );
            if (($result['body']['success'] ?? false) !== true && $result['status'] >= 400) {
                return response()->json($result['body'], $result['status']);
            }
        }

        $subSuperAdmin->forceFill([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'is_active' => (bool) ($validated['is_active'] ?? $subSuperAdmin->is_active),
            'permissions' => $validated['permissions'] ?? $subSuperAdmin->permissions,
        ])->save();

        return response()->json([
            'success' => true,
            'sub_superadmin' => $subSuperAdmin->fresh(),
        ]);
    }

    private function bearerToken(Request $request): string
    {
        $header = (string) $request->header('Authorization', '');
        if (preg_match('/Bearer\s+(\S+)/i', $header, $m)) {
            return $m[1];
        }

        abort(401, 'Auth token missing.');
    }
}
