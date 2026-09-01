<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/**
 * Legacy approval-request endpoints. Institution admins now block/unblock directly;
 * POST handlers delegate to StaffController / StudentController for old bookmarks.
 */
class RequestController extends Controller
{
    public function storeStaffRequest(Request $request)
    {
        $request->validate([
            'user_id' => 'required|exists:admins,id',
            'request_type' => 'required|in:block_user,unblock_user',
        ]);

        $request->merge([
            'action' => $request->input('request_type') === 'unblock_user' ? 'unblock' : 'block',
        ]);

        return app(StaffController::class)->toggleStatus($request, (int) $request->input('user_id'));
    }

    public function storeStudentBlockRequest(Request $request)
    {
        $validated = $request->validate([
            'user_id' => 'required|integer|exists:users,id',
            'request_type' => 'required|in:block_user,unblock_user',
        ]);

        $request->merge([
            'action' => $validated['request_type'] === 'unblock_user' ? 'unblock' : 'block',
        ]);

        return app(StudentController::class)->toggleStatus($request, (string) $validated['user_id']);
    }
}
