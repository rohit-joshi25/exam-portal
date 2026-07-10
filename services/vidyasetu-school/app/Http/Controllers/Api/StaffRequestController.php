<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\StaffRequest;
use App\Models\SuperAdmin;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StaffRequestController extends Controller
{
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

        if ($request->filled('search')) {
            $search = $request->string('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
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
            'email' => ['required', 'email', 'max:255', 'unique:staff_requests,email'],
            'mobile' => ['required', 'digits:10'],
            'staff_type' => ['required', 'in:teacher,admin_staff,librarian,lab_assistant'],
            'photo' => ['nullable', 'string', 'max:500'],
            'aadhaar_name' => ['nullable', 'string', 'max:191'],
            'aadhaar_number' => ['nullable', 'digits:12'],
            'aadhaar_dob' => ['nullable', 'date'],
            'aadhaar_gender' => ['nullable', 'in:male,female,other'],
            'professional_details' => ['required', 'array'],
            'role' => ['required', 'in:staff,sub_admin,invigilator'],
            'password' => ['required', 'string'],
            'login_method' => ['required', 'in:password,otp'],
            'two_factor' => ['nullable', 'boolean'],
        ]);

        if (
            StaffRequest::query()
                ->where('email', $validated['email'])
                ->where('status', 'pending_verification')
                ->exists()
        ) {
            return response()->json([
                'success' => false,
                'message' => 'A staff request for this email is already pending.',
            ], 422);
        }

        $staffRequest = StaffRequest::query()->create([
            ...$validated,
            'school_id' => (int) $admin->school_id,
            'requester_id' => (int) $admin->id,
            'status' => 'pending_verification',
            'two_factor' => (bool) ($validated['two_factor'] ?? false),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Staff request submitted for verification.',
            'id' => $staffRequest->id,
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

    public function show(StaffRequest $staffRequest): JsonResponse
    {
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

        DB::transaction(function () use ($staffRequest, $actor) {
            Admin::query()->create([
                'school_id' => $staffRequest->school_id,
                'name' => $staffRequest->name,
                'email' => $staffRequest->email,
                'mobile' => $staffRequest->mobile,
                'password' => $staffRequest->password,
                'role' => $staffRequest->role,
                'photo' => $staffRequest->photo,
                'staff_type' => $staffRequest->staff_type,
                'professional_details' => $staffRequest->professional_details,
                'aadhaar_number' => $staffRequest->aadhaar_number,
                'aadhaar_dob' => $staffRequest->aadhaar_dob,
                'aadhaar_gender' => $staffRequest->aadhaar_gender,
                'status' => 'active',
                'login_method' => $staffRequest->login_method,
                'two_factor' => $staffRequest->two_factor,
            ]);

            $staffRequest->update([
                'status' => 'approved',
                'approved_by' => $actor->id,
                'approved_at' => now(),
            ]);
        });

        return response()->json([
            'success' => true,
            'message' => 'Staff request approved and user account created.',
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

        return response()->json([
            'success' => true,
            'message' => 'Staff request has been rejected.',
        ]);
    }
}
