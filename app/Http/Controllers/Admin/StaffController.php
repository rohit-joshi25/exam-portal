<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\AdminServiceException;
use App\Http\Controllers\Concerns\InteractsWithAdminService;
use App\Http\Controllers\Controller;
use App\Models\StaffRequest;
use App\Services\Admin\AdminServiceClient;
use Illuminate\Http\Request;

class StaffController extends Controller
{
    use InteractsWithAdminService;

    public function __construct(
        private readonly AdminServiceClient $admins,
    ) {}

    public function index(Request $request)
    {
        $tab = $request->get('tab', 'staff');
        $status = $request->get('status', 'all');

        // Staff onboarding requests stay on school/staff_requests domain (not admin-service).
        if ($tab === 'requests') {
            $admin = auth('admin')->user();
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

        $query = array_filter([
            'search' => $request->query('search'),
            'page' => $request->query('page'),
            'per_page' => 20,
        ], fn ($value) => $value !== null && $value !== '');

        try {
            $result = $this->admins->listStaff(
                $request->session()->get('admin_auth_token'),
                $request->session()->get('admin_refresh_token'),
                $query,
            );
            $this->syncAdminServiceTokens($request, $result, 'admin');

            if (($result['status'] ?? 0) === 200 && ($result['body']['success'] ?? false)) {
                $staff = $this->hydrateAdminPaginator($request, $result['body'], 20);

                return view('admin.staff.index', compact('tab', 'status', 'staff'));
            }

            $error = (string) ($result['body']['message'] ?? 'Unable to load staff from admin-service.');
        } catch (AdminServiceException $e) {
            $error = $e->getMessage();
        }

        return view('admin.staff.index', [
            'tab' => $tab,
            'status' => $status,
            'staff' => $this->emptyAdminPaginator($request, 20),
        ])->with('error', $error);
    }
}
