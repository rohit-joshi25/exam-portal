<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StaffController extends Controller
{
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
            'data' => $staff->items(),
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
        /** @var Admin $admin */
        $admin = $request->attributes->get('auth_user');
        abort_unless((int) $staff->school_id === (int) $admin->school_id, 404);
        abort_if($staff->role === Admin::ROLE_SCHOOL_ADMIN, 404);

        return response()->json([
            'success' => true,
            'staff' => $staff,
        ]);
    }
}
