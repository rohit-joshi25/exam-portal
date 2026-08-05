<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\MasksAadhaar;
use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Services\IdentityClient;
use App\Services\SchoolClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminController extends Controller
{
    use MasksAadhaar;

    public function __construct(
        private readonly IdentityClient $identity,
        private readonly SchoolClient $schools,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $query = Admin::query();

        if ($request->filled('search')) {
            $search = $request->string('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('mobile', 'like', "%{$search}%");
            });
        }

        if ($request->filled('role')) {
            $query->where('role', $request->string('role'));
        }

        if ($request->filled('school_id')) {
            $query->where('school_id', (int) $request->input('school_id'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        $perPage = min(100, max(1, (int) $request->input('per_page', 15)));
        $admins = $query->with('school:id,name,code')->latest()->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $this->serializeAdmins($admins->items()),
            'meta' => [
                'current_page' => $admins->currentPage(),
                'last_page' => $admins->lastPage(),
                'per_page' => $admins->perPage(),
                'total' => $admins->total(),
            ],
        ]);
    }

    public function show(Admin $admin): JsonResponse
    {
        $admin->loadMissing('school:id,name,code');

        return response()->json([
            'success' => true,
            'admin' => $this->serializeAdmin($admin),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $this->validateAdmin($request, null);
        $this->assertSchoolActiveIfSet($validated['school_id'] ?? null);

        $token = $this->bearerToken($request);
        $result = $this->identity->createAdmin($token, [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'mobile' => $validated['mobile'] ?? null,
            'password' => $validated['password'],
            'role' => $validated['role'],
            'school_id' => $validated['school_id'] ?? null,
            'status' => $validated['status'],
        ]);

        if (($result['body']['success'] ?? false) !== true) {
            return response()->json($result['body'], $result['status'] >= 400 ? $result['status'] : 422);
        }

        $adminId = (int) ($result['body']['id'] ?? $result['body']['admin']['id'] ?? 0);
        $admin = Admin::query()->findOrFail($adminId);
        $admin->forceFill([
            'login_method' => $validated['login_method'],
            'two_factor' => (bool) ($validated['two_factor'] ?? false),
        ])->save();

        return response()->json([
            'success' => true,
            'admin' => $this->serializeAdmin($admin->fresh()),
        ], 201);
    }

    public function update(Request $request, Admin $admin): JsonResponse
    {
        $validated = $this->validateAdmin($request, $admin->id);
        $this->assertSchoolActiveIfSet($validated['school_id'] ?? null);

        if (! empty($validated['password'])) {
            $result = $this->identity->resetAdminPassword(
                $this->bearerToken($request),
                $admin->id,
                $validated['password']
            );
            if (($result['body']['success'] ?? false) !== true && $result['status'] >= 400) {
                return response()->json($result['body'], $result['status']);
            }
        }

        $admin->forceFill([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'mobile' => $validated['mobile'] ?? null,
            'role' => $validated['role'],
            'school_id' => $validated['school_id'] ?? null,
            'status' => $validated['status'],
            'login_method' => $validated['login_method'],
            'two_factor' => (bool) ($validated['two_factor'] ?? false),
        ])->save();

        return response()->json([
            'success' => true,
            'admin' => $this->serializeAdmin($admin->fresh()),
        ]);
    }

    public function storeSchoolAdmin(Request $request, int $schoolId): JsonResponse
    {
        $this->assertSchoolActive($schoolId);

        $validated = $this->validateSchoolAdmin($request, null);
        $validated['school_id'] = $schoolId;

        $token = $this->bearerToken($request);
        $result = $this->identity->createAdmin($token, [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'mobile' => $validated['mobile'] ?? null,
            'password' => $validated['password'],
            'role' => $validated['role'],
            'school_id' => $schoolId,
            'status' => $validated['status'],
        ]);

        if (($result['body']['success'] ?? false) !== true) {
            return response()->json($result['body'], $result['status'] >= 400 ? $result['status'] : 422);
        }

        $adminId = (int) ($result['body']['id'] ?? $result['body']['admin']['id'] ?? 0);
        $admin = Admin::query()->findOrFail($adminId);
        $admin->forceFill([
            'login_method' => $validated['login_method'],
            'two_factor' => (bool) ($validated['two_factor'] ?? false),
            'aadhaar_number' => $validated['aadhaar_number'] ?? null,
            'aadhaar_name' => $validated['aadhaar_name'] ?? null,
            'aadhaar_dob' => $validated['aadhaar_dob'] ?? null,
            'aadhaar_gender' => $validated['aadhaar_gender'] ?? null,
            'staff_type' => $validated['staff_type'] ?? null,
        ])->save();

        return response()->json([
            'success' => true,
            'admin' => $this->serializeAdmin($admin->fresh()),
        ], 201);
    }

    public function updateSchoolAdmin(Request $request, int $schoolId, Admin $admin): JsonResponse
    {
        abort_unless((int) $admin->school_id === $schoolId, 404);
        $this->assertSchoolActive($schoolId);

        $validated = $this->validateSchoolAdmin($request, $admin->id);

        if (! empty($validated['password'])) {
            $result = $this->identity->resetAdminPassword(
                $this->bearerToken($request),
                $admin->id,
                $validated['password']
            );
            if (($result['body']['success'] ?? false) !== true && $result['status'] >= 400) {
                return response()->json($result['body'], $result['status']);
            }
        }

        $admin->forceFill([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'mobile' => $validated['mobile'] ?? null,
            'role' => $validated['role'],
            'status' => $validated['status'],
            'login_method' => $validated['login_method'],
            'two_factor' => (bool) ($validated['two_factor'] ?? false),
            'aadhaar_number' => $validated['aadhaar_number'] ?? null,
            'aadhaar_name' => $validated['aadhaar_name'] ?? null,
            'aadhaar_dob' => $validated['aadhaar_dob'] ?? null,
            'aadhaar_gender' => $validated['aadhaar_gender'] ?? null,
            'staff_type' => $validated['staff_type'] ?? null,
        ])->save();

        return response()->json([
            'success' => true,
            'admin' => $this->serializeAdmin($admin->fresh()),
        ]);
    }

    private function assertSchoolActiveIfSet(mixed $schoolId): void
    {
        if ($schoolId === null || $schoolId === '') {
            return;
        }

        $this->assertSchoolActive((int) $schoolId);
    }

    private function assertSchoolActive(int $schoolId): void
    {
        if (! $this->schools->isActive($schoolId)) {
            abort(422, 'School inactive or unavailable');
        }
    }

    private function bearerToken(Request $request): string
    {
        $header = (string) $request->header('Authorization', '');
        if (preg_match('/Bearer\s+(\S+)/i', $header, $m)) {
            return $m[1];
        }

        abort(401, 'Auth token missing.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateAdmin(Request $request, ?int $ignoreId): array
    {
        return $request->validate([
            'name' => 'required|string|max:255',
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('admins', 'email')->ignore($ignoreId),
            ],
            'mobile' => 'nullable|string|max:20',
            'password' => ($ignoreId ? 'nullable' : 'required').'|string|min:8',
            'role' => 'required|in:school_admin,sub_admin,invigilator,staff',
            'school_id' => 'nullable|integer',
            'status' => 'required|in:active,blocked,pending',
            'login_method' => 'required|in:password,otp',
            'two_factor' => 'nullable|boolean',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validateSchoolAdmin(Request $request, ?int $ignoreId): array
    {
        return $request->validate([
            'name' => 'required|string|max:255',
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('admins', 'email')->ignore($ignoreId),
            ],
            'mobile' => 'nullable|string|max:20',
            'password' => ($ignoreId ? 'nullable' : 'required').'|string|min:8',
            'role' => 'required|in:school_admin,sub_admin,invigilator,staff',
            'status' => 'required|in:active,blocked,pending',
            'login_method' => 'required|in:password,otp',
            'two_factor' => 'nullable|boolean',
            'staff_type' => 'nullable|string|max:50',
            'aadhaar_number' => 'nullable|string|max:20',
            'aadhaar_name' => 'nullable|string|max:255',
            'aadhaar_dob' => 'nullable|date',
            'aadhaar_gender' => 'nullable|in:male,female,other',
        ]);
    }
}
