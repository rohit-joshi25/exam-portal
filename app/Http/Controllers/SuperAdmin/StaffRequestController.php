<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Exceptions\SchoolServiceException;
use App\Http\Controllers\Controller;
use App\Models\StaffRequest;
use Illuminate\Http\Request;

class StaffRequestController extends Controller
{
    public function __construct(
        private readonly \App\Services\School\SchoolServiceClient $schools,
    ) {}

    public function index(Request $request)
    {
        $status = $request->string('status')->toString();
        if (! in_array($status, ['pending', 'approved', 'rejected', 'all'], true)) {
            $status = 'pending';
        }

        $query = StaffRequest::query()->with(['school', 'requester']);

        if ($status === 'pending') {
            $query->where('status', 'pending_verification');
        } elseif ($status === 'approved') {
            $query->where('status', 'approved');
        } elseif ($status === 'rejected') {
            $query->where('status', 'rejected');
        }

        if ($request->filled('school_id')) {
            $query->where('school_id', $request->integer('school_id'));
        }

        if ($request->filled('search')) {
            $search = $request->string('search')->toString();
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('staff_type', 'like', "%{$search}%")
                    ->orWhere('role', 'like', "%{$search}%");
            });
        }

        $counts = [
            'pending' => StaffRequest::query()->where('status', 'pending_verification')->count(),
            'approved' => StaffRequest::query()->where('status', 'approved')->count(),
            'rejected' => StaffRequest::query()->where('status', 'rejected')->count(),
            'all' => StaffRequest::query()->count(),
        ];

        $pendingRequests = $query->latest()->paginate(15)->withQueryString();
        $schools = \App\Models\School::query()->orderBy('name')->get(['id', 'name']);

        return view('superadmin.staff-requests.index', compact(
            'pendingRequests',
            'counts',
            'status',
            'schools',
        ));
    }

    public function show(StaffRequest $staffRequest)
    {
        $staffRequest->load(['school', 'requester', 'approver']);

        return view('superadmin.staff-requests.show', compact('staffRequest'));
    }

    public function approve(Request $request, StaffRequest $staffRequest)
    {
        if ($staffRequest->status !== 'pending_verification') {
            return back()->with('error', 'This request has already been processed.');
        }

        if ($staffRequest->hasUnreadablePii()) {
            return back()->with(
                'error',
                'Contact details for this request cannot be decrypted (old encryption key). Ask the institution admin to submit a new staff request with a fresh email and mobile.'
            );
        }

        try {
            $result = $this->schools->superAdminApproveStaffRequest(
                $request->session()->get('superadmin_auth_token'),
                $request->session()->get('superadmin_refresh_token'),
                (int) $staffRequest->id,
            );
        } catch (SchoolServiceException $e) {
            return back()->with('error', 'Institution service is temporarily unavailable. Please try again later.');
        }

        $this->syncSuperAdminRefreshedTokens($request, $result);
        if (($result['status'] ?? 500) !== 200 || ! ($result['body']['success'] ?? false)) {
            return back()->with('error', $result['body']['message'] ?? 'Unable to approve staff request.');
        }

        return redirect()->route('superadmin.staff-requests.index')->with('success', 'Staff request approved and user account created.');
    }

    public function reject(Request $request, StaffRequest $staffRequest)
    {
        $request->validate([
            'rejection_reason' => ['required', 'string', 'max:1000'],
        ]);

        if ($staffRequest->status !== 'pending_verification') {
            return back()->with('error', 'This request has already been processed.');
        }

        try {
            $result = $this->schools->superAdminRejectStaffRequest(
                $request->session()->get('superadmin_auth_token'),
                $request->session()->get('superadmin_refresh_token'),
                (int) $staffRequest->id,
                (string) $request->input('rejection_reason'),
            );
        } catch (SchoolServiceException $e) {
            return back()->with('error', 'Institution service is temporarily unavailable. Please try again later.');
        }

        $this->syncSuperAdminRefreshedTokens($request, $result);
        if (($result['status'] ?? 500) !== 200 || ! ($result['body']['success'] ?? false)) {
            return back()->with('error', $result['body']['message'] ?? 'Unable to reject staff request.');
        }

        return redirect()->route('superadmin.staff-requests.index')->with('success', 'Staff request has been rejected.');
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
