<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\SuperAdmin\Concerns\CallsSuperAdminBff;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class StaffRequestController extends Controller
{
    use CallsSuperAdminBff;

    public function index(Request $request): View
    {
        try {
            $body = $this->bffGet($request, '/api/v1/staff-requests', array_filter([
                'status' => $request->query('status'),
                'page' => $request->query('page'),
                'per_page' => 15,
            ], fn ($v) => $v !== null && $v !== ''));

            $key = isset($body['staff_requests']) ? 'staff_requests' : 'data';

            return view('superadmin.staff-requests.index', [
                'pendingRequests' => $this->paginateFromBody($request, $body, $key),
            ]);
        } catch (RuntimeException $e) {
            $this->flashBffError($request, $e);

            return view('superadmin.staff-requests.index', [
                'pendingRequests' => $this->emptyPaginator($request),
            ]);
        }
    }

    public function show(Request $request, int $staffRequest): View|RedirectResponse
    {
        try {
            $body = $this->bffGet($request, '/api/v1/staff-requests/'.$staffRequest);
            $row = $body['data'] ?? $body['staff_request'] ?? $body;

            return view('superadmin.staff-requests.show', [
                'staffRequest' => web_object(is_array($row) ? $row : ['id' => $staffRequest]),
            ]);
        } catch (RuntimeException $e) {
            return redirect()->route('superadmin.staff-requests.index')->with('error', $e->getMessage());
        }
    }

    public function approve(Request $request, int $staffRequest): RedirectResponse
    {
        try {
            $this->bffPost($request, '/api/v1/staff-requests/'.$staffRequest.'/approve', $request->except(['_token']));
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('superadmin.staff-requests.index')->with('success', 'Staff request approved.');
    }

    public function reject(Request $request, int $staffRequest): RedirectResponse
    {
        try {
            $this->bffPost($request, '/api/v1/staff-requests/'.$staffRequest.'/reject', $request->except(['_token']));
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('superadmin.staff-requests.index')->with('success', 'Staff request rejected.');
    }
}
