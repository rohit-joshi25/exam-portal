<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\StaffRequest;
use App\Models\SuperAdmin;
use App\Services\IdentityClient;
use App\Services\NotificationClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class StaffRequestController extends Controller
{
    public function __construct(
        private readonly IdentityClient $identity,
        private readonly NotificationClient $notifications,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $admin = $request->attributes->get('auth_user');
        if (! $admin instanceof Admin) {
            return response()->json(['message' => 'Unauthorized.'], 401);
        }

        $query = StaffRequest::query()->where('school_id', (int) $admin->school_id);

        $status = $request->string('status')->toString();
        if ($status === 'pending') {
            $query->where('status', 'pending_verification');
        } elseif (in_array($status, ['approved', 'rejected'], true)) {
            $query->where('status', $status);
        }

        // Email is encrypted at rest — search non-encrypted columns only.
        if ($request->filled('search')) {
            $search = $request->string('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('staff_type', 'like', "%{$search}%")
                    ->orWhere('role', 'like', "%{$search}%");
            });
        }

        $perPage = min(100, max(1, (int) $request->input('per_page', 20)));
        $requests = $query->latest()->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $requests->items(),
            'meta' => [
                'current_page' => $requests->currentPage(),
                'last_page' => $requests->lastPage(),
                'per_page' => $requests->perPage(),
                'total' => $requests->total(),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $admin = $request->attributes->get('auth_user');
        if (! $admin instanceof Admin) {
            return response()->json(['message' => 'Unauthorized.'], 401);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'mobile' => ['required', 'digits:10'],
            'staff_type' => ['required', 'in:teacher,admin_staff,librarian,lab_assistant'],
            'photo' => ['nullable', 'string', 'max:500'],
            'aadhaar_name' => ['nullable', 'string', 'max:191'],
            'aadhaar_number' => ['nullable', 'digits:12'],
            'aadhaar_dob' => ['nullable', 'date'],
            'aadhaar_gender' => ['nullable', 'in:male,female,other'],
            'professional_details' => ['required', 'array'],
            'role' => ['required', 'in:staff,sub_admin,invigilator'],
            'password' => ['required', 'string', 'min:8'],
            'login_method' => ['required', 'in:password,otp'],
            'two_factor' => ['nullable', 'boolean'],
        ]);

        $pendingDuplicate = StaffRequest::query()
            ->where('status', 'pending_verification')
            ->get()
            ->contains(fn (StaffRequest $row) => strcasecmp((string) $row->email, $validated['email']) === 0);

        if ($pendingDuplicate) {
            return response()->json([
                'success' => false,
                'message' => 'A staff request for this email is already pending.',
            ], 422);
        }

        if (Admin::query()->where('email', $validated['email'])->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'An account with this email already exists.',
            ], 422);
        }

        $bearer = $this->bearerToken($request);
        if ($bearer === null) {
            return response()->json(['message' => 'Unauthorized.'], 401);
        }

        try {
            $created = $this->identity->createStaffMember($bearer, [
                'name' => $validated['name'],
                'email' => $validated['email'],
                'mobile' => $validated['mobile'],
                'password' => $validated['password'],
                'role' => $validated['role'],
                'staff_type' => $validated['staff_type'],
                'photo' => $validated['photo'] ?? null,
                'professional_details' => $validated['professional_details'],
                'login_method' => $validated['login_method'],
                'two_factor' => (bool) ($validated['two_factor'] ?? false),
                'aadhaar_name' => $validated['aadhaar_name'] ?? null,
                'aadhaar_number' => $validated['aadhaar_number'] ?? null,
                'aadhaar_dob' => $validated['aadhaar_dob'] ?? null,
                'aadhaar_gender' => $validated['aadhaar_gender'] ?? null,
            ]);
        } catch (RuntimeException $e) {
            $status = $e->getCode() >= 400 && $e->getCode() < 600 ? (int) $e->getCode() : 502;

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], $status);
        }

        $staffRequest = StaffRequest::query()->create([
            ...$validated,
            'school_id' => (int) $admin->school_id,
            'requester_id' => (int) $admin->id,
            'status' => 'approved',
            'approved_by' => null,
            'approved_at' => now(),
            'two_factor' => (bool) ($validated['two_factor'] ?? false),
        ]);

        $this->notifications->sendEmail(
            (string) $validated['email'],
            'Welcome to '.config('app.name', 'VidyaSetu'),
            'Your staff account has been created. You can sign in with the email and password provided by your institution admin.',
            [
                'staff_request_id' => $staffRequest->id,
                'admin_id' => $created['id'],
                'event' => 'staff.created',
            ]
        );

        Log::info('staff.created_by_institution_admin', [
            'staff_request_id' => $staffRequest->id,
            'admin_id' => $created['id'],
            'school_id' => $admin->school_id,
            'requester_id' => $admin->id,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Staff member created successfully.',
            'id' => $created['id'],
            'staff_request' => $staffRequest,
        ], 201);
    }

    public function superAdminIndex(Request $request): JsonResponse
    {
        $perPage = min(100, max(1, (int) $request->input('per_page', 15)));
        $requests = StaffRequest::query()
            ->with('school:id,name,code')
            ->where('status', 'pending_verification')
            ->latest()
            ->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $requests->items(),
            'meta' => [
                'current_page' => $requests->currentPage(),
                'last_page' => $requests->lastPage(),
                'per_page' => $requests->perPage(),
                'total' => $requests->total(),
            ],
        ]);
    }

    public function show(Request $request, StaffRequest $staffRequest): JsonResponse
    {
        $actor = $request->attributes->get('auth_user');

        if ($actor instanceof Admin) {
            if ((int) $staffRequest->school_id !== (int) $actor->school_id) {
                return response()->json(['message' => 'Forbidden.'], 403);
            }
        } elseif (! $actor instanceof SuperAdmin) {
            return response()->json(['message' => 'Unauthorized.'], 401);
        }

        $staffRequest->load('school:id,name,code');

        return response()->json([
            'success' => true,
            'staff_request' => $staffRequest,
        ]);
    }

    public function approve(Request $request, StaffRequest $staffRequest): JsonResponse
    {
        $actor = $request->attributes->get('auth_user');
        if (! $actor instanceof SuperAdmin) {
            return response()->json(['message' => 'Unauthorized.'], 401);
        }

        if ($staffRequest->status !== 'pending_verification') {
            return response()->json([
                'success' => false,
                'message' => 'This request has already been processed.',
            ], 422);
        }

        $bearer = $this->bearerToken($request);
        if ($bearer === null) {
            return response()->json(['message' => 'Unauthorized.'], 401);
        }

        $passwordIsHash = $staffRequest->hasHashedPassword();

        try {
            $created = $this->identity->createAdmin($bearer, [
                'name' => $staffRequest->name,
                'email' => $staffRequest->email,
                'mobile' => $staffRequest->mobile,
                'password' => $staffRequest->password,
                'password_is_hash' => $passwordIsHash,
                'role' => $staffRequest->role,
                'school_id' => $staffRequest->school_id,
                'status' => 'active',
            ]);
        } catch (RuntimeException $e) {
            $status = $e->getCode() >= 400 && $e->getCode() < 600 ? (int) $e->getCode() : 502;

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], $status);
        }

        DB::transaction(function () use ($staffRequest, $actor) {
            $staffRequest->update([
                'status' => 'approved',
                'approved_by' => $actor->id,
                'approved_at' => now(),
            ]);
        });

        $this->notifications->sendEmail(
            (string) $staffRequest->email,
            'Staff request approved',
            'Your staff access request has been approved. You can now sign in.',
            [
                'staff_request_id' => $staffRequest->id,
                'admin_id' => $created['id'],
                'event' => 'staff_request.approved',
            ]
        );

        Log::info('staff_request.approved', [
            'staff_request_id' => $staffRequest->id,
            'admin_id' => $created['id'],
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Staff request approved and user account created via identity-service.',
            'admin_id' => $created['id'],
        ]);
    }

    public function reject(Request $request, StaffRequest $staffRequest): JsonResponse
    {
        $actor = $request->attributes->get('auth_user');
        if (! $actor instanceof SuperAdmin) {
            return response()->json(['message' => 'Unauthorized.'], 401);
        }

        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'max:1000'],
        ]);

        if ($staffRequest->status !== 'pending_verification') {
            return response()->json([
                'success' => false,
                'message' => 'This request has already been processed.',
            ], 422);
        }

        $staffRequest->update([
            'status' => 'rejected',
            'rejection_reason' => $validated['rejection_reason'],
        ]);

        $this->notifications->sendEmail(
            (string) $staffRequest->email,
            'Staff request rejected',
            'Your staff access request was rejected. Reason: '.$validated['rejection_reason'],
            ['staff_request_id' => $staffRequest->id, 'event' => 'staff_request.rejected']
        );

        return response()->json([
            'success' => true,
            'message' => 'Staff request has been rejected.',
        ]);
    }

    private function bearerToken(Request $request): ?string
    {
        $header = (string) $request->header('Authorization', '');
        if (! str_starts_with($header, 'Bearer ')) {
            return null;
        }

        $token = trim(substr($header, 7));

        return $token !== '' ? $token : null;
    }
}
