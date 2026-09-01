<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\AdminServiceException;
use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\StaffRequest;
use App\Services\Admin\AdminServiceClient;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Log;

class StaffController extends Controller
{
    public function __construct(
        private readonly AdminServiceClient $admins,
    ) {}

    public function index(Request $request)
    {
        $admin = auth('admin')->user();
        $tab = $request->get('tab', 'staff');
        $status = $request->get('status', 'all');

        if ($tab === 'requests') {
            $query = StaffRequest::where('school_id', $admin->school_id);

            if ($status === 'pending') {
                $query->where('status', 'pending_verification');
            } elseif (in_array($status, ['approved', 'rejected'], true)) {
                $query->where('status', $status);
            }

            if ($request->filled('search')) {
                $search = $request->search;
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('staff_type', 'like', "%{$search}%")
                        ->orWhere('role', 'like', "%{$search}%");
                });
            }

            $requests = $query->latest()->paginate(20);

            return view('admin.staff.index', compact('tab', 'status', 'requests'));
        }

        if ($this->admins->isEnabled()) {
            try {
                $query = array_filter([
                    'search' => $request->input('search'),
                    'status' => in_array($request->input('status'), ['active', 'blocked', 'pending'], true)
                        ? $request->input('status')
                        : null,
                    'per_page' => 20,
                    'page' => $request->integer('page', 1),
                ], fn ($v) => $v !== null && $v !== '');

                $result = $this->admins->adminListStaff(
                    $request->session()->get('admin_auth_token'),
                    $request->session()->get('admin_refresh_token'),
                    $query,
                );
                $this->syncAdminRefreshedTokens($request, $result);

                if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false)) {
                    $staff = $this->hydrateStaffPaginator($request, $result['body']);

                    return view('admin.staff.index', compact('tab', 'status', 'staff'));
                }

                Log::warning('Admin staff list micro call failed, falling back to DB', [
                    'status' => $result['status'] ?? null,
                ]);
            } catch (AdminServiceException $e) {
                Log::warning('Admin staff list micro unavailable, falling back to DB', [
                    'message' => $e->getMessage(),
                ]);
            }
        }

        $query = Admin::where('school_id', $admin->school_id)
            ->where('role', '!=', 'school_admin');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('staff_type', 'like', "%{$search}%");
            });
        }

        if (in_array($request->input('status'), ['active', 'blocked', 'pending'], true)) {
            $query->where('status', $request->input('status'));
        }

        $staff = $query->latest()->paginate(20);

        return view('admin.staff.index', compact('tab', 'status', 'staff'));
    }

    /**
     * @param  array<string, mixed>  $body
     */
    private function hydrateStaffPaginator(Request $request, array $body): LengthAwarePaginator
    {
        $rows = $body['data'] ?? [];
        $meta = $body['meta'] ?? [];
        $items = collect($rows)->map(function (array $row): Admin {
            $admin = new Admin;
            unset($row['password']);
            $admin->forceFill($row);
            $admin->exists = true;

            return $admin;
        });

        return new LengthAwarePaginator(
            $items,
            (int) ($meta['total'] ?? $items->count()),
            (int) ($meta['per_page'] ?? 20),
            (int) ($meta['current_page'] ?? 1),
            [
                'path' => $request->url(),
                'query' => $request->query(),
            ],
        );
    }

    /**
     * Block or unblock a staff member immediately (no Super Admin approval).
     */
    public function toggleStatus(Request $request, int $id)
    {
        $actor = auth('admin')->user();
        abort_unless($actor?->canManageStaffRequests(), 403);

        $validated = $request->validate([
            'action' => ['required', 'in:block,unblock'],
        ]);

        $target = Admin::query()
            ->where('school_id', $actor->school_id)
            ->where('role', '!=', Admin::ROLE_SCHOOL_ADMIN)
            ->findOrFail($id);

        $newStatus = $validated['action'] === 'block' ? 'blocked' : 'active';

        if ($newStatus === 'blocked' && $target->status === 'blocked') {
            return back()->with('error', 'This staff member is already blocked.');
        }

        if ($newStatus === 'active' && $target->status === 'active') {
            return back()->with('error', 'This staff member is already active.');
        }

        if ($this->admins->isEnabled()) {
            try {
                $result = $this->admins->adminUpdateStaff(
                    $request->session()->get('admin_auth_token'),
                    $request->session()->get('admin_refresh_token'),
                    $id,
                    ['status' => $newStatus],
                );
                $this->syncAdminRefreshedTokens($request, $result);

                if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false)) {
                    $label = $newStatus === 'blocked' ? 'blocked' : 'unblocked';

                    return back()->with('success', "Staff member {$label} successfully.");
                }

                Log::warning('Admin staff toggle micro call failed, falling back to DB', [
                    'status' => $result['status'] ?? null,
                ]);
            } catch (AdminServiceException $e) {
                Log::warning('Admin staff toggle micro unavailable, falling back to DB', [
                    'message' => $e->getMessage(),
                ]);
            }
        }

        $target->update(['status' => $newStatus]);
        $label = $newStatus === 'blocked' ? 'blocked' : 'unblocked';

        return back()->with('success', "Staff member {$label} successfully.");
    }

    /**
     * @param  array{refreshed_token?:string,refreshed_refresh_token?:string}  $result
     */
    private function syncAdminRefreshedTokens(Request $request, array $result): void
    {
        if (! empty($result['refreshed_token'])) {
            $request->session()->put('admin_auth_token', $result['refreshed_token']);
        }
        if (! empty($result['refreshed_refresh_token'])) {
            $request->session()->put('admin_refresh_token', $result['refreshed_refresh_token']);
        }
    }
}
