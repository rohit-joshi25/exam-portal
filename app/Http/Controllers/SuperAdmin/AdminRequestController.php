<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Exceptions\AdminServiceException;
use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\AdminRequest;
use App\Models\School;
use App\Services\Admin\AdminServiceClient;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class AdminRequestController extends Controller
{
    public function __construct(
        private readonly AdminServiceClient $admins,
    ) {}

    public function index(Request $request)
    {
        if ($this->admins->isEnabled()) {
            try {
                $result = $this->admins->superAdminListAdminRequests(
                    $request->session()->get('superadmin_auth_token'),
                    $request->session()->get('superadmin_refresh_token'),
                    [
                        'per_page' => 15,
                        'page' => $request->integer('page', 1),
                    ],
                );
                $this->syncSuperAdminRefreshedTokens($request, $result);

                if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false)) {
                    $requests = $this->hydrateRequestPaginator($request, $result['body']);

                    return view('superadmin.admin-requests.index', compact('requests'));
                }

                Log::warning('SuperAdmin admin-requests list micro call failed, falling back to DB', [
                    'status' => $result['status'] ?? null,
                ]);
            } catch (AdminServiceException $e) {
                Log::warning('SuperAdmin admin-requests list micro unavailable, falling back to DB', [
                    'message' => $e->getMessage(),
                ]);
            }
        }

        $requests = AdminRequest::with(['school', 'requester', 'targetUser'])
            ->latest()
            ->paginate(15);

        return view('superadmin.admin-requests.index', compact('requests'));
    }

    public function action(Request $request, AdminRequest $adminRequest)
    {
        $request->validate([
            'action' => 'required|in:approve,reject',
            'rejection_reason' => 'nullable|required_if:action,reject|string|max:500',
        ]);

        if ($this->admins->isEnabled()) {
            try {
                $payload = [
                    'action' => $request->input('action'),
                ];
                if ($request->input('action') === 'reject') {
                    $payload['rejection_reason'] = $request->input('rejection_reason');
                }

                $result = $this->admins->superAdminActionAdminRequest(
                    $request->session()->get('superadmin_auth_token'),
                    $request->session()->get('superadmin_refresh_token'),
                    (int) $adminRequest->id,
                    $payload,
                );
                $this->syncSuperAdminRefreshedTokens($request, $result);

                if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false)) {
                    $message = 'Request processed successfully.';
                    if ($request->input('action') === 'reject') {
                        $message = 'Request rejected successfully.';
                    } elseif ($request->input('action') === 'approve') {
                        $target = $result['body']['admin'] ?? $result['body']['admin_request']['target_user'] ?? null;
                        $name = is_array($target) ? ($target['name'] ?? 'user') : 'user';
                        $type = $adminRequest->request_type;
                        if ($type === 'block_user') {
                            $message = "User <strong>{$name}</strong> has been blocked.";
                        } elseif ($type === 'unblock_user') {
                            $message = "User <strong>{$name}</strong> has been unblocked.";
                        } else {
                            $message = 'Request approved successfully.';
                        }
                    }

                    return back()->with('success', $message);
                }

                if (($result['status'] ?? 500) === 422) {
                    return back()->with('error', $result['body']['message'] ?? 'Unable to process request.');
                }

                throw ValidationException::withMessages([
                    'action' => $result['body']['message'] ?? 'Unable to process request.',
                ]);
            } catch (AdminServiceException $e) {
                Log::warning('SuperAdmin admin-request action micro unavailable, falling back to DB', [
                    'message' => $e->getMessage(),
                ]);
            }
        }

        if ($adminRequest->status !== 'pending') {
            return back()->with('error', 'This request has already been processed.');
        }

        if ($request->action === 'reject') {
            $adminRequest->update([
                'status' => 'rejected',
                'rejection_reason' => $request->rejection_reason,
            ]);

            return back()->with('success', 'Request rejected successfully.');
        }

        $targetUser = Admin::find($adminRequest->target_user_id);

        if (! $targetUser) {
            $adminRequest->update([
                'status' => 'rejected',
                'rejection_reason' => 'Target user no longer exists in the system.',
            ]);

            return back()->with('error', 'Target user not found. Request has been marked as rejected.');
        }

        $successMessage = 'Request approved successfully.';

        switch ($adminRequest->request_type) {
            case 'block_user':
                $targetUser->update(['status' => 'blocked']);
                $successMessage = "User <strong>{$targetUser->name}</strong> has been blocked.";
                break;

            case 'unblock_user':
                $targetUser->update(['status' => 'active']);
                $successMessage = "User <strong>{$targetUser->name}</strong> has been unblocked.";
                break;
        }

        $adminRequest->update(['status' => 'approved']);

        return back()->with('success', $successMessage);
    }

    /**
     * @param  array<string, mixed>  $body
     */
    private function hydrateRequestPaginator(Request $request, array $body): LengthAwarePaginator
    {
        $rows = $body['data'] ?? [];
        $meta = $body['meta'] ?? [];
        $items = collect($rows)->map(fn (array $row): AdminRequest => $this->hydrateAdminRequest($row));

        return new LengthAwarePaginator(
            $items,
            (int) ($meta['total'] ?? $items->count()),
            (int) ($meta['per_page'] ?? 15),
            (int) ($meta['current_page'] ?? 1),
            [
                'path' => $request->url(),
                'query' => $request->query(),
            ],
        );
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function hydrateAdminRequest(array $row): AdminRequest
    {
        $model = new AdminRequest;
        $schoolRow = $row['school'] ?? null;
        $requesterRow = $row['requester'] ?? null;
        $targetRow = $row['target_user'] ?? $row['targetUser'] ?? null;
        unset($row['school'], $row['requester'], $row['target_user'], $row['targetUser'], $row['actor']);

        $model->forceFill($row);
        $model->exists = true;

        if (is_array($schoolRow)) {
            $school = new School;
            $school->forceFill($schoolRow);
            $school->exists = true;
            $model->setRelation('school', $school);
        }

        if (is_array($requesterRow)) {
            $requester = new Admin;
            $requester->forceFill($requesterRow);
            $requester->exists = true;
            $model->setRelation('requester', $requester);
        }

        if (is_array($targetRow)) {
            $target = new Admin;
            $target->forceFill($targetRow);
            $target->exists = true;
            $model->setRelation('targetUser', $target);
        }

        return $model;
    }

    /**
     * @param  array{refreshed_token?:string,refreshed_refresh_token?:string}  $result
     */
    private function syncSuperAdminRefreshedTokens(Request $request, array $result): void
    {
        if (! empty($result['refreshed_token'])) {
            $request->session()->put('superadmin_auth_token', $result['refreshed_token']);
        }
        if (! empty($result['refreshed_refresh_token'])) {
            $request->session()->put('superadmin_refresh_token', $result['refreshed_refresh_token']);
        }
    }
}
