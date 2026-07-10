<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Exceptions\SchoolServiceException;
use App\Http\Controllers\Controller;
use App\Models\StaffRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class StaffRequestController extends Controller
{
    public function __construct(
        private readonly \App\Services\School\SchoolServiceClient $schools,
    ) {}

    public function index()
    {
        $pendingRequests = StaffRequest::with(['school', 'requester'])
            ->where('status', 'pending_verification')
            ->latest()
            ->paginate(15);

        return view('superadmin.staff-requests.index', compact('pendingRequests'));
    }

    public function show(StaffRequest $staffRequest)
    {
        $staffRequest->load(['school', 'requester']);
        return view('superadmin.staff-requests.show', compact('staffRequest'));
    }

    public function approve(Request $request, StaffRequest $staffRequest)
    {
        if ($staffRequest->status !== 'pending_verification') {
            return back()->with('error', 'This request has already been processed.');
        }

        try {
            $result = $this->schools->superAdminApproveStaffRequest(
                $request->session()->get('superadmin_auth_token'),
                $request->session()->get('superadmin_refresh_token'),
                (int) $staffRequest->id,
            );
        } catch (SchoolServiceException $e) {
            return back()->with('error', 'School service is temporarily unavailable. Please try again later.');
        }

        $this->syncSuperAdminRefreshedTokens($request, $result);
        if (($result['status'] ?? 500) !== 200 || ! ($result['body']['success'] ?? false)) {
            return back()->with('error', $result['body']['message'] ?? 'Unable to approve staff request.');
        }

        return redirect()->route('superadmin.staff-requests.index')->with('success', 'Staff request approved and user account created.');
    }

    public function reject(Request $request, StaffRequest $staffRequest)
    {
        $request->validate(['rejection_reason' => 'required|string|max:1000']);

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
            return back()->with('error', 'School service is temporarily unavailable. Please try again later.');
        }

        $this->syncSuperAdminRefreshedTokens($request, $result);
        if (($result['status'] ?? 500) !== 200 || ! ($result['body']['success'] ?? false)) {
            return back()->with('error', $result['body']['message'] ?? 'Unable to reject staff request.');
        }

        return redirect()->route('superadmin.staff-requests.index')->with('success', 'Staff request has been rejected.');
    }

    /**
     * @param array{refreshed_token?:string,refreshed_refresh_token?:string} $result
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
