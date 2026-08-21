<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\AdminServiceException;
use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\AdminRequest;
use App\Models\User;
use App\Services\Admin\AdminServiceClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class RequestController extends Controller
{
    public function __construct(
        private readonly AdminServiceClient $admins,
    ) {}

    public function index(Request $request)
    {
        $requests = AdminRequest::with('targetUser')
            ->where('school_id', Auth::user()->school_id)
            ->where('requester_id', Auth::id())
            ->latest()
            ->paginate(15);

        return view('admin.staff.requests_index', compact('requests'));
    }

    public function createStaffRequest(Request $request)
    {
        if ($this->admins->isEnabled()) {
            try {
                $result = $this->admins->adminRequestTargets(
                    $request->session()->get('admin_auth_token'),
                    $request->session()->get('admin_refresh_token'),
                );
                $this->syncAdminRefreshedTokens($request, $result);

                if (($result['status'] ?? 500) === 200 && ($result['body']['success'] ?? false)) {
                    $staffMembers = collect($result['body']['data'] ?? [])->map(function (array $row): Admin {
                        $admin = new Admin;
                        unset($row['password']);
                        $admin->forceFill($row);
                        $admin->exists = true;

                        return $admin;
                    });

                    return view('admin.staff.request_reset_block', compact('staffMembers'));
                }

                Log::warning('Admin request targets micro call failed, falling back to DB', [
                    'status' => $result['status'] ?? null,
                ]);
            } catch (AdminServiceException $e) {
                Log::warning('Admin request targets micro unavailable, falling back to DB', [
                    'message' => $e->getMessage(),
                ]);
            }
        }

        $staffMembers = Admin::where('school_id', Auth::user()->school_id)
            ->where('role', '!=', 'school_admin')
            ->where(function ($query) {
                $query->whereIn('role', ['staff', 'sub_admin'])
                    ->orWhere('staff_type', 'teacher');
            })->get();

        return view('admin.staff.request_reset_block', compact('staffMembers'));
    }

    public function storeStaffRequest(Request $request)
    {
        $request->validate([
            'user_id' => 'required|exists:admins,id',
            'request_type' => 'required|in:block_user,unblock_user',
            'reason' => 'required|string|max:500',
        ]);

        if ($this->admins->isEnabled()) {
            try {
                $result = $this->admins->adminCreateAdminRequest(
                    $request->session()->get('admin_auth_token'),
                    $request->session()->get('admin_refresh_token'),
                    [
                        'user_id' => (int) $request->input('user_id'),
                        'request_type' => $request->input('request_type'),
                        'reason' => $request->input('reason'),
                    ],
                );
                $this->syncAdminRefreshedTokens($request, $result);

                if (($result['status'] ?? 500) === 201 && ($result['body']['success'] ?? false)) {
                    return back()->with('success', 'Request submitted successfully to Superadmin.');
                }

                $errors = $result['body']['errors'] ?? [];
                if (is_array($errors) && $errors !== []) {
                    throw ValidationException::withMessages($errors);
                }

                throw ValidationException::withMessages([
                    'user_id' => $result['body']['message'] ?? 'Unable to submit request.',
                ]);
            } catch (AdminServiceException $e) {
                Log::warning('Admin create admin-request micro unavailable, falling back to DB', [
                    'message' => $e->getMessage(),
                ]);
            }
        }

        AdminRequest::create([
            'school_id' => Auth::user()->school_id,
            'requester_id' => Auth::id(),
            'target_type' => AdminRequest::TARGET_ADMIN,
            'target_user_id' => $request->user_id,
            'request_type' => $request->request_type,
            'reason' => $request->reason,
            'status' => 'pending',
        ]);

        return back()->with('success', 'Request submitted successfully to Superadmin.');
    }

    public function createStudentBlockRequest(Request $request)
    {
        $admin = Auth::user();

        $students = User::query()
            ->where('role', 'student')
            ->where('school_id', $admin->school_id)
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'admission_number', 'grade', 'status']);

        $recent = AdminRequest::query()
            ->with(['targetStudent'])
            ->where('school_id', $admin->school_id)
            ->where('requester_id', $admin->id)
            ->where('target_type', AdminRequest::TARGET_STUDENT)
            ->latest()
            ->limit(10)
            ->get();

        return view('admin.students.request-block', compact('students', 'recent'));
    }

    public function storeStudentBlockRequest(Request $request)
    {
        $admin = Auth::user();

        $validated = $request->validate([
            'user_id' => 'required|integer|exists:users,id',
            'request_type' => 'required|in:block_user,unblock_user',
            'reason' => 'required|string|max:500',
        ]);

        $student = User::query()
            ->where('role', 'student')
            ->where('school_id', $admin->school_id)
            ->whereKey((int) $validated['user_id'])
            ->firstOrFail();

        $pendingExists = AdminRequest::query()
            ->where('school_id', $admin->school_id)
            ->where('target_type', AdminRequest::TARGET_STUDENT)
            ->where('target_user_id', $student->id)
            ->where('request_type', $validated['request_type'])
            ->where('status', 'pending')
            ->exists();

        if ($pendingExists) {
            return back()->with('error', 'A pending request already exists for this student and action.')->withInput();
        }

        $isBlocked = in_array((string) $student->status, ['inactive', 'blocked'], true);

        if ($validated['request_type'] === 'block_user' && $isBlocked) {
            return back()->with('error', 'This student is already blocked / inactive.')->withInput();
        }

        if ($validated['request_type'] === 'unblock_user' && ! $isBlocked) {
            return back()->with('error', 'This student is already active.')->withInput();
        }

        AdminRequest::create([
            'school_id' => $admin->school_id,
            'requester_id' => $admin->id,
            'target_type' => AdminRequest::TARGET_STUDENT,
            'target_user_id' => $student->id,
            'request_type' => $validated['request_type'],
            'reason' => $validated['reason'],
            'status' => 'pending',
        ]);

        return back()->with('success', 'Student block/unblock request submitted to Super Admin.');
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
