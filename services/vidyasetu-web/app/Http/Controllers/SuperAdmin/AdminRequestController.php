<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\SuperAdmin\Concerns\CallsSuperAdminBff;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class AdminRequestController extends Controller
{
    use CallsSuperAdminBff;

    public function index(Request $request): View
    {
        try {
            $body = $this->bffGet($request, '/api/v1/admin-requests', array_filter([
                'status' => $request->query('status'),
                'page' => $request->query('page'),
                'per_page' => 15,
            ], fn ($v) => $v !== null && $v !== ''));

            $key = isset($body['admin_requests']) ? 'admin_requests' : 'data';

            return view('superadmin.admin-requests.index', [
                'requests' => $this->paginateFromBody($request, $body, $key),
            ]);
        } catch (RuntimeException $e) {
            $this->flashBffError($request, $e);

            return view('superadmin.admin-requests.index', [
                'requests' => $this->emptyPaginator($request),
            ]);
        }
    }

    public function action(Request $request, int $adminRequest): RedirectResponse
    {
        try {
            $this->bffPost($request, '/api/v1/admin-requests/'.$adminRequest.'/action', $request->except(['_token']));
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Admin request updated.');
    }
}
