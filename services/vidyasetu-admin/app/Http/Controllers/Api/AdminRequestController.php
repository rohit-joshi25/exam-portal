<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\AdminRequest;
use App\Models\SuperAdmin;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminRequestController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $perPage = min(100, max(1, (int) $request->input('per_page', 15)));
        $requests = AdminRequest::query()
            ->with([
                'school:id,name,code',
                'requester:id,name,email',
                'targetUser:id,name,email,status,role',
                'actor:id,name,email',
            ])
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

    public function store(Request $request): JsonResponse
    {
        /** @var Admin $admin */
        $admin = $request->attributes->get('auth_user');

        $validated = $request->validate([
            'user_id' => 'required|integer|exists:admins,id',
            'request_type' => 'required|in:block_user,unblock_user',
            'reason' => 'required|string|max:500',
        ]);

        $target = Admin::query()->findOrFail($validated['user_id']);
        abort_unless((int) $target->school_id === (int) $admin->school_id, 403);

        $adminRequest = AdminRequest::query()->create([
            'school_id' => $admin->school_id,
            'requester_id' => $admin->id,
            'target_user_id' => $target->id,
            'request_type' => $validated['request_type'],
            'reason' => $validated['reason'],
            'status' => 'pending',
        ]);

        return response()->json([
            'success' => true,
            'admin_request' => $adminRequest->load(['requester:id,name,email', 'targetUser:id,name,email,status,role']),
        ], 201);
    }

    public function targets(Request $request): JsonResponse
    {
        /** @var Admin $admin */
        $admin = $request->attributes->get('auth_user');

        $targets = Admin::query()
            ->where('school_id', $admin->school_id)
            ->where(function ($q) {
                $q->whereIn('role', [Admin::ROLE_STAFF, Admin::ROLE_SUB_ADMIN])
                    ->orWhere('staff_type', 'teacher');
            })
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'role', 'status', 'staff_type']);

        return response()->json([
            'success' => true,
            'data' => $targets,
        ]);
    }

    public function action(Request $request, AdminRequest $adminRequest): JsonResponse
    {
        $validated = $request->validate([
            'action' => 'required|in:approve,reject',
            'rejection_reason' => 'required_if:action,reject|nullable|string|max:500',
        ]);

        if ($adminRequest->status !== 'pending') {
            return response()->json([
                'success' => false,
                'message' => 'Only pending requests can be actioned.',
            ], 422);
        }

        /** @var SuperAdmin|null $actor */
        $actor = $request->attributes->get('auth_user');
        $actedBy = $actor instanceof SuperAdmin ? (int) $actor->id : null;
        $actedAt = now();

        if ($validated['action'] === 'reject') {
            $adminRequest->forceFill([
                'status' => 'rejected',
                'rejection_reason' => $validated['rejection_reason'] ?? null,
                'acted_by' => $actedBy,
                'acted_at' => $actedAt,
            ])->save();

            return response()->json([
                'success' => true,
                'admin_request' => $adminRequest->fresh()->load(['actor:id,name,email']),
            ]);
        }

        $target = Admin::query()->findOrFail($adminRequest->target_user_id);
        // Identity has no admin disable/enable API today — flip local status only.
        // When identity grows a disable endpoint, call it here before/after this write.
        if ($adminRequest->request_type === 'block_user') {
            $target->status = 'blocked';
        } elseif ($adminRequest->request_type === 'unblock_user') {
            $target->status = 'active';
        }
        $target->save();

        $adminRequest->forceFill([
            'status' => 'approved',
            'rejection_reason' => null,
            'acted_by' => $actedBy,
            'acted_at' => $actedAt,
        ])->save();

        return response()->json([
            'success' => true,
            'admin_request' => $adminRequest->fresh()->load([
                'targetUser:id,name,email,status,role',
                'actor:id,name,email',
            ]),
            'admin' => $target->fresh(),
        ]);
    }
}
