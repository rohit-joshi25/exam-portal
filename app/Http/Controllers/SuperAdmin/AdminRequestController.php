<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Exceptions\AdminServiceException;
use App\Http\Controllers\Concerns\InteractsWithAdminService;
use App\Http\Controllers\Controller;
use App\Models\AdminRequest;
use App\Services\Admin\AdminServiceClient;
use Illuminate\Http\Request;

class AdminRequestController extends Controller
{
    use InteractsWithAdminService;

    public function __construct(
        private readonly AdminServiceClient $admins,
    ) {}

    public function index(Request $request)
    {
        $query = array_filter([
            'page' => $request->query('page'),
            'per_page' => 15,
        ], fn ($value) => $value !== null && $value !== '');

        try {
            $result = $this->admins->listAdminRequests(
                $request->session()->get('superadmin_auth_token'),
                $request->session()->get('superadmin_refresh_token'),
                $query,
            );
            $this->syncAdminServiceTokens($request, $result, 'superadmin');

            if (($result['status'] ?? 0) === 200 && ($result['body']['success'] ?? false)) {
                $requests = $this->hydrateAdminRequestPaginator($request, $result['body'], 15);

                return view('superadmin.admin-requests.index', compact('requests'));
            }

            $error = (string) ($result['body']['message'] ?? 'Unable to load admin requests from admin-service.');
        } catch (AdminServiceException $e) {
            $error = $e->getMessage();
        }

        return view('superadmin.admin-requests.index', [
            'requests' => $this->emptyAdminPaginator($request, 15),
        ])->with('error', $error);
    }

    public function action(Request $request, AdminRequest $adminRequest)
    {
        $request->validate([
            'action' => 'required|in:approve,reject',
            'rejection_reason' => 'nullable|required_if:action,reject|string|max:500',
        ]);

        $payload = [
            'action' => $request->action,
            'rejection_reason' => $request->rejection_reason,
        ];

        $message = $request->action === 'reject'
            ? 'Request rejected successfully.'
            : 'Request approved successfully.';

        return $this->callAdminServiceMutation(
            $request,
            'superadmin',
            fn (string $token, string $refresh) => $this->admins->actionAdminRequest($token, $refresh, (int) $adminRequest->id, $payload),
            [200],
            null,
            $message,
            true,
        );
    }
}
