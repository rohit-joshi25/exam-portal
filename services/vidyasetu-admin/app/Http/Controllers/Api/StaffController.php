<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\MasksAadhaar;
use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Services\IdentityClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class StaffController extends Controller
{
    use MasksAadhaar;

    public function __construct(private readonly IdentityClient $identity) {}

    public function index(Request $request): JsonResponse
    {
        /** @var Admin $admin */
        $admin = $request->attributes->get('auth_user');

        $query = Admin::query()
            ->where('school_id', $admin->school_id)
            ->where('role', '!=', Admin::ROLE_SCHOOL_ADMIN);

        if ($request->filled('search')) {
            $search = $request->string('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('mobile', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        if ($request->filled('role')) {
            $query->where('role', $request->string('role'));
        }

        $perPage = min(100, max(1, (int) $request->input('per_page', 15)));
        $staff = $query->latest()->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $this->serializeAdmins($staff->items()),
            'meta' => [
                'current_page' => $staff->currentPage(),
                'last_page' => $staff->lastPage(),
                'per_page' => $staff->perPage(),
                'total' => $staff->total(),
            ],
        ]);
    }

    public function show(Request $request, Admin $staff): JsonResponse
    {
        $this->assertSchoolStaff($request, $staff);

        return response()->json([
            'success' => true,
            'staff' => $this->serializeAdmin($staff),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        /** @var Admin $actor */
        $actor = $request->attributes->get('auth_user');
        abort_unless($actor instanceof Admin && $actor->school_id, 403);

        // School admins must use school-service staff-request wizard (identity create is SA-only).
        if ($actor->role === Admin::ROLE_SCHOOL_ADMIN) {
            return response()->json([
                'success' => false,
                'message' => 'School admins must create staff via the school-service staff-request wizard, not this endpoint.',
            ], 403);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => ['required', 'email', 'max:255', Rule::unique('admins', 'email')],
            'mobile' => 'nullable|string|max:20',
            'password' => 'required|string|min:8',
            'role' => 'required|in:sub_admin,invigilator,staff',
            'status' => 'required|in:active,blocked,pending',
            'login_method' => 'required|in:password,otp',
            'two_factor' => 'nullable|boolean',
            'staff_type' => 'nullable|string|max:50',
            'professional_details' => 'nullable|array',
            'aadhaar_number' => 'nullable|string|max:20',
            'aadhaar_name' => 'nullable|string|max:255',
            'aadhaar_dob' => 'nullable|date',
            'aadhaar_gender' => 'nullable|in:male,female,other',
        ]);

        // Staff create still goes through identity (PDF: credentials owned by identity).
        // Uses same superadmin provision path as school approve when bearer is SA.
        $token = $this->bearerToken($request);
        $result = $this->identity->createAdmin($token, [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'mobile' => $validated['mobile'] ?? null,
            'password' => $validated['password'],
            'role' => $validated['role'],
            'school_id' => (int) $actor->school_id,
            'status' => $validated['status'],
        ]);

        if (($result['body']['success'] ?? false) !== true) {
            return response()->json($result['body'], $result['status'] >= 400 ? $result['status'] : 422);
        }

        $adminId = (int) ($result['body']['id'] ?? $result['body']['admin']['id'] ?? 0);
        $staff = Admin::query()->findOrFail($adminId);
        $staff->forceFill([
            'login_method' => $validated['login_method'],
            'two_factor' => (bool) ($validated['two_factor'] ?? false),
            'staff_type' => $validated['staff_type'] ?? null,
            'professional_details' => $validated['professional_details'] ?? null,
            'aadhaar_number' => $validated['aadhaar_number'] ?? null,
            'aadhaar_name' => $validated['aadhaar_name'] ?? null,
            'aadhaar_dob' => $validated['aadhaar_dob'] ?? null,
            'aadhaar_gender' => $validated['aadhaar_gender'] ?? null,
        ])->save();

        return response()->json([
            'success' => true,
            'staff' => $this->serializeAdmin($staff->fresh()),
        ], 201);
    }

    public function update(Request $request, Admin $staff): JsonResponse
    {
        $this->assertSchoolStaff($request, $staff);

        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'email' => [
                'sometimes',
                'required',
                'email',
                'max:255',
                Rule::unique('admins', 'email')->ignore($staff->id),
            ],
            'mobile' => 'nullable|string|max:20',
            'password' => 'nullable|string|min:8',
            'role' => 'sometimes|required|in:sub_admin,invigilator,staff',
            'status' => 'sometimes|required|in:active,blocked,pending',
            'login_method' => 'sometimes|required|in:password,otp',
            'two_factor' => 'nullable|boolean',
            'staff_type' => 'nullable|string|max:50',
            'professional_details' => 'nullable|array',
            'aadhaar_number' => 'nullable|string|max:20',
            'aadhaar_name' => 'nullable|string|max:255',
            'aadhaar_dob' => 'nullable|date',
            'aadhaar_gender' => 'nullable|in:male,female,other',
        ]);

        if (! empty($validated['password'])) {
            $result = $this->identity->resetAdminPassword(
                $this->bearerToken($request),
                $staff->id,
                $validated['password']
            );
            if (($result['body']['success'] ?? false) !== true && $result['status'] >= 400) {
                return response()->json($result['body'], $result['status']);
            }
            unset($validated['password']);
        }

        $staff->fill($validated);
        $staff->save();

        return response()->json([
            'success' => true,
            'staff' => $this->serializeAdmin($staff->fresh()),
        ]);
    }

    public function destroy(Request $request, Admin $staff): JsonResponse
    {
        $this->assertSchoolStaff($request, $staff);

        $staff->status = 'blocked';
        $staff->save();

        return response()->json([
            'success' => true,
            'message' => 'Staff blocked successfully.',
            'staff' => $this->serializeAdmin($staff->fresh()),
        ]);
    }

    private function assertSchoolStaff(Request $request, Admin $staff): void
    {
        /** @var Admin $admin */
        $admin = $request->attributes->get('auth_user');
        abort_unless((int) $staff->school_id === (int) $admin->school_id, 404);
        abort_if($staff->role === Admin::ROLE_SCHOOL_ADMIN, 404);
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
