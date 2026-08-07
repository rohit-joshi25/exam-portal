<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\CallsAdminBff;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class StaffController extends Controller
{
    use CallsAdminBff;

    public function index(Request $request): View
    {
        try {
            $body = $this->bffGet($request, '/api/v1/staff', array_filter([
                'search' => $request->query('search'),
                'tab' => $request->query('tab'),
                'page' => $request->query('page'),
                'per_page' => 20,
            ], fn ($v) => $v !== null && $v !== ''));

            $key = isset($body['staff']) ? 'staff' : 'data';

            return view('admin.staff.index', [
                'staff' => $this->paginateFromBody($request, $body, $key),
                'tab' => $request->query('tab', 'staff'),
                'requests' => $this->emptyPaginator($request, 20),
            ]);
        } catch (RuntimeException $e) {
            $this->flashBffError($request, $e);

            return view('admin.staff.index', [
                'staff' => $this->emptyPaginator($request, 20),
                'tab' => $request->query('tab', 'staff'),
                'requests' => $this->emptyPaginator($request, 20),
            ]);
        }
    }

    public function step1(Request $request): View
    {
        return view('admin.staff.wizard.step1');
    }

    public function postStep1(Request $request): RedirectResponse
    {
        $request->session()->put('admin_staff_wizard', array_merge(
            $request->session()->get('admin_staff_wizard', []),
            $request->except(['_token'])
        ));

        return redirect()->route('admin.staff.create.step2');
    }

    public function step2(Request $request): View|RedirectResponse
    {
        if (! $request->session()->has('admin_staff_wizard')) {
            return redirect()->route('admin.staff.create.step1');
        }

        return view('admin.staff.wizard.step2');
    }

    public function postStep2(Request $request): RedirectResponse
    {
        $request->session()->put('admin_staff_wizard', array_merge(
            $request->session()->get('admin_staff_wizard', []),
            $request->except(['_token'])
        ));

        return redirect()->route('admin.staff.create.step3');
    }

    public function step3(Request $request): View|RedirectResponse
    {
        if (! $request->session()->has('admin_staff_wizard')) {
            return redirect()->route('admin.staff.create.step1');
        }

        return view('admin.staff.wizard.step3');
    }

    public function postStep3(Request $request): RedirectResponse
    {
        $request->session()->put('admin_staff_wizard', array_merge(
            $request->session()->get('admin_staff_wizard', []),
            $request->except(['_token'])
        ));

        return redirect()->route('admin.staff.create.review');
    }

    public function review(Request $request): View|RedirectResponse
    {
        $wizard = $request->session()->get('admin_staff_wizard');
        if (! is_array($wizard)) {
            return redirect()->route('admin.staff.create.step1');
        }

        return view('admin.staff.wizard.review', [
            'wizard' => web_object($wizard),
        ]);
    }

    public function submit(Request $request): RedirectResponse
    {
        $wizard = $request->session()->get('admin_staff_wizard', []);
        try {
            $this->bffPost($request, '/api/v1/staff', is_array($wizard) ? $wizard : []);
            $request->session()->forget('admin_staff_wizard');
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.staff.index')->with('success', 'Staff created.');
    }

    public function requestsIndex(Request $request): View
    {
        return view('admin.staff.requests_index', [
            'requests' => $this->emptyPaginator($request, 20),
        ]);
    }

    public function createStaffRequest(Request $request): View
    {
        $staffMembers = collect();
        $error = null;

        try {
            $body = $this->bffGet($request, '/api/v1/admin-requests/targets');
            $rows = $body['data'] ?? [];
            if (! is_array($rows)) {
                $rows = [];
            }
            $staffMembers = web_collect($rows);
        } catch (RuntimeException $e) {
            // Fallback: full staff list if targets endpoint is unavailable.
            try {
                $body = $this->bffGet($request, '/api/v1/staff', ['per_page' => 200]);
                $rows = $body['data'] ?? $body['staff'] ?? [];
                if (! is_array($rows)) {
                    $rows = [];
                }
                $staffMembers = web_collect($rows);
            } catch (RuntimeException $inner) {
                $this->flashBffError($request, $inner);
                $error = $inner->getMessage();
            }
        }

        return view('admin.staff.request_reset_block', [
            'staffMembers' => $staffMembers,
            'error' => $error,
        ]);
    }

    public function storeStaffRequest(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'user_id' => 'required|integer',
            'request_type' => 'required|in:block_user,unblock_user',
            'reason' => 'required|string|max:500',
        ]);

        try {
            $this->bffPost($request, '/api/v1/admin-requests', $validated);
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('admin.requests.staff.index')
            ->with('success', 'Request submitted successfully to Superadmin.');
    }
}
