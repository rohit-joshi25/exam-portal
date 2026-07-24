<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\InteractsWithAdminService;
use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\AdminRequest;
use App\Services\Admin\AdminServiceClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RequestController extends Controller
{
    use InteractsWithAdminService;

    public function __construct(
        private readonly AdminServiceClient $admins,
    ) {}

    public function createStaffRequest(Request $request)
    {
        $token = (string) $request->session()->get('admin_auth_token', '');
        $refresh = (string) $request->session()->get('admin_refresh_token', '');
        $staffMembers = null;

        if ($token !== '' && $this->admins->isEnabled()) {
            try {
                $result = $this->admins->adminRequestTargets($token, $refresh);
                $this->syncAdminServiceTokens($request, $result, 'admin');
                if (($result['status'] ?? 0) === 200 && ($result['body']['success'] ?? false)) {
                    $staffMembers = collect($result['body']['data'] ?? []);
                }
            } catch (\Throwable) {
                $staffMembers = null;
            }
        }

        if ($staffMembers === null) {
            $staffMembers = Admin::where('school_id', Auth::user()->school_id)
                ->where('role', '!=', 'school_admin')
                ->where(function ($query) {
                    $query->whereIn('role', ['staff', 'sub_admin'])
                        ->orWhere('staff_type', 'teacher');
                })->get();
        }

        return view('admin.staff.request_reset_block', compact('staffMembers'));
    }

    public function storeStaffRequest(Request $request)
    {
        $request->validate([
            'user_id' => 'required|exists:admins,id',
            'request_type' => 'required|in:block_user,unblock_user',
            'reason' => 'required|string|max:500',
        ]);

        $payload = $request->only(['user_id', 'request_type', 'reason']);

        $redirect = $this->tryAdminServiceMutation(
            $request,
            'admin',
            fn (string $token, string $refresh) => $this->admins->createAdminRequest($token, $refresh, $payload),
            [201, 200],
            null,
            'Request submitted successfully to Superadmin.',
            true,
        );
        if ($redirect !== null) {
            return $redirect;
        }

        AdminRequest::create([
            'school_id' => Auth::user()->school_id,
            'requester_id' => Auth::id(),
            'target_user_id' => $request->user_id,
            'request_type' => $request->request_type,
            'reason' => $request->reason,
            'status' => 'pending',
        ]);

        return back()->with('success', 'Request submitted successfully to Superadmin.');
    }
}
