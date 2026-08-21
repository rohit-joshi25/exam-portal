<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Exceptions\AdminServiceException;
use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\AdminRequest;
use App\Models\School;
use App\Models\User;
use App\Services\Admin\AdminServiceClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class AdminRequestController extends Controller
{
    public function __construct(
        private readonly AdminServiceClient $admins,
    ) {}

    public function index(Request $request)
    {
        $status = $request->string('status')->toString();
        if (! in_array($status, ['pending', 'approved', 'rejected', 'all'], true)) {
            $status = 'pending';
        }

        $query = AdminRequest::query()->with(['school', 'requester', 'targetUser', 'targetStudent']);

        if ($status !== 'all') {
            $query->where('status', $status);
        }

        if ($request->filled('school_id')) {
            $query->where('school_id', $request->integer('school_id'));
        }

        if ($request->filled('request_type')) {
            $query->where('request_type', $request->string('request_type')->toString());
        }

        if ($request->filled('target_type')) {
            $query->where('target_type', $request->string('target_type')->toString());
        }

        if ($request->filled('search')) {
            $search = $request->string('search')->toString();
            $query->where(function ($q) use ($search) {
                $q->where('reason', 'like', "%{$search}%")
                    ->orWhereHas('requester', function ($rq) use ($search) {
                        $rq->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    })
                    ->orWhereHas('targetUser', function ($tq) use ($search) {
                        $tq->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    })
                    ->orWhereHas('targetStudent', function ($tq) use ($search) {
                        $tq->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%")
                            ->orWhere('admission_number', 'like', "%{$search}%");
                    })
                    ->orWhereHas('school', function ($sq) use ($search) {
                        $sq->where('name', 'like', "%{$search}%");
                    });
            });
        }

        $counts = [
            'pending' => AdminRequest::query()->where('status', 'pending')->count(),
            'approved' => AdminRequest::query()->where('status', 'approved')->count(),
            'rejected' => AdminRequest::query()->where('status', 'rejected')->count(),
            'all' => AdminRequest::query()->count(),
        ];

        $requests = $query->latest()->paginate(15)->withQueryString();
        $schools = School::query()->orderBy('name')->get(['id', 'name']);

        return view('superadmin.admin-requests.index', compact(
            'requests',
            'counts',
            'status',
            'schools',
        ));
    }

    public function action(Request $request, AdminRequest $adminRequest)
    {
        $request->validate([
            'action' => 'required|in:approve,reject',
            'rejection_reason' => 'nullable|required_if:action,reject|string|max:500',
        ]);

        // Student targets are handled in the BFF DB path — admin-service only knows staff admins.
        if (! $adminRequest->isStudentTarget() && $this->admins->isEnabled()) {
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
                            $message = "{$name} has been blocked.";
                        } elseif ($type === 'unblock_user') {
                            $message = "{$name} has been unblocked.";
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

        if ($adminRequest->isStudentTarget()) {
            $targetStudent = User::query()
                ->where('role', 'student')
                ->whereKey($adminRequest->target_user_id)
                ->first();

            if (! $targetStudent) {
                $adminRequest->update([
                    'status' => 'rejected',
                    'rejection_reason' => 'Target student no longer exists in the system.',
                ]);

                return back()->with('error', 'Target student not found. Request has been marked as rejected.');
            }

            if ($adminRequest->request_type === 'block_user') {
                $targetStudent->update(['status' => 'inactive']);
                $successMessage = "{$targetStudent->name} has been blocked.";
            } else {
                $targetStudent->update(['status' => 'active']);
                $successMessage = "{$targetStudent->name} has been unblocked.";
            }

            $adminRequest->update(['status' => 'approved']);

            return back()->with('success', $successMessage);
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
                $successMessage = "{$targetUser->name} has been blocked.";
                break;

            case 'unblock_user':
                $targetUser->update(['status' => 'active']);
                $successMessage = "{$targetUser->name} has been unblocked.";
                break;
        }

        $adminRequest->update(['status' => 'approved']);

        return back()->with('success', $successMessage);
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
