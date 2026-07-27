<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\AdminServiceException;
use App\Http\Controllers\Concerns\InteractsWithAdminService;
use App\Http\Controllers\Controller;
use App\Services\Admin\AdminServiceClient;
use Illuminate\Http\Request;

class RequestController extends Controller
{
    use InteractsWithAdminService;

    public function __construct(
        private readonly AdminServiceClient $admins,
    ) {}

    public function createStaffRequest(Request $request)
    {
        $staffMembers = collect();
        $error = null;

        try {
            $result = $this->admins->adminRequestTargets(
                $request->session()->get('admin_auth_token'),
                $request->session()->get('admin_refresh_token'),
            );
            $this->syncAdminServiceTokens($request, $result, 'admin');

            if (($result['status'] ?? 0) === 200 && ($result['body']['success'] ?? false)) {
                $staffMembers = collect($result['body']['data'] ?? [])
                    ->map(fn (array $row) => $this->hydrateAdminModel($row));
            } else {
                $error = (string) ($result['body']['message'] ?? 'Unable to load staff targets from admin-service.');
            }
        } catch (AdminServiceException $e) {
            $error = $e->getMessage();
        }

        $view = view('admin.staff.request_reset_block', compact('staffMembers'));

        return $error ? $view->with('error', $error) : $view;
    }

    public function storeStaffRequest(Request $request)
    {
        $request->validate([
            'user_id' => 'required|integer',
            'request_type' => 'required|in:block_user,unblock_user',
            'reason' => 'required|string|max:500',
        ]);

        $payload = $request->only(['user_id', 'request_type', 'reason']);

        return $this->callAdminServiceMutation(
            $request,
            'admin',
            fn (string $token, string $refresh) => $this->admins->createAdminRequest($token, $refresh, $payload),
            [201, 200],
            null,
            'Request submitted successfully to Superadmin.',
            true,
        );
    }
}
