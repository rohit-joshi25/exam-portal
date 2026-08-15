<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\SupportServiceException;
use App\Http\Controllers\Controller;
use App\Services\Support\SupportServiceClient;
use Illuminate\Http\Request;

class SupportController extends Controller
{
    public function __construct(
        private readonly SupportServiceClient $support,
    ) {}

    public function index(Request $request)
    {
        $tickets = [];
        $error = null;
        $role = auth('admin')->user()->role ?? '';

        try {
            $result = $this->support->adminList(
                $request->session()->get('admin_auth_token'),
                $request->session()->get('admin_refresh_token'),
                $request->only('status'),
            );
            $this->sync($request, $result);
            if (($result['status'] ?? 0) === 200) {
                $tickets = $result['body']['tickets'] ?? [];
            } else {
                $error = $result['body']['message'] ?? 'Unable to load tickets.';
            }
        } catch (SupportServiceException $e) {
            $error = $e->getMessage();
        }

        return view('admin.support.index', compact('tickets', 'error', 'role'));
    }

    public function create()
    {
        return view('admin.support.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'category' => 'required|in:exam,registration_payment,account,platform,other',
            'subject' => 'required|string|max:180',
            'body' => 'required|string|max:5000',
            'priority' => 'nullable|in:normal,high',
        ]);

        try {
            $result = $this->support->adminCreate(
                $request->session()->get('admin_auth_token'),
                $request->session()->get('admin_refresh_token'),
                $validated,
            );
            $this->sync($request, $result);
            if (($result['status'] ?? 0) === 201) {
                $id = (int) ($result['body']['ticket']['id'] ?? 0);

                return redirect()->route('admin.support.show', $id)->with('success', 'Ticket sent to superadmin.');
            }

            return back()->withInput()->with('error', $result['body']['message'] ?? 'Could not create ticket.');
        } catch (SupportServiceException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function show(Request $request, int $id)
    {
        $role = auth('admin')->user()->role ?? '';
        $assignees = [];

        try {
            $result = $this->support->adminShow(
                $request->session()->get('admin_auth_token'),
                $request->session()->get('admin_refresh_token'),
                $id,
            );
            $this->sync($request, $result);
            if (($result['status'] ?? 0) === 404) {
                abort(404);
            }
            if (($result['status'] ?? 0) !== 200) {
                return redirect()->route('admin.support.index')->with('error', $result['body']['message'] ?? 'Ticket not found.');
            }

            if ($role === 'school_admin') {
                $assignResult = $this->support->adminAssignees(
                    $request->session()->get('admin_auth_token'),
                    $request->session()->get('admin_refresh_token'),
                );
                $this->sync($request, $assignResult);
                $assignees = $assignResult['body']['assignees'] ?? [];
            }

            return view('admin.support.show', [
                'ticket' => $result['body']['ticket'] ?? [],
                'role' => $role,
                'assignees' => $assignees,
            ]);
        } catch (SupportServiceException $e) {
            return redirect()->route('admin.support.index')->with('error', $e->getMessage());
        }
    }

    public function reply(Request $request, int $id)
    {
        $validated = $request->validate(['body' => 'required|string|max:5000']);

        try {
            $result = $this->support->adminReply(
                $request->session()->get('admin_auth_token'),
                $request->session()->get('admin_refresh_token'),
                $id,
                $validated,
            );
            $this->sync($request, $result);
            if (($result['status'] ?? 0) === 200) {
                return redirect()->route('admin.support.show', $id)->with('success', 'Reply sent.');
            }

            return back()->withInput()->with('error', $result['body']['message'] ?? 'Could not send reply.');
        } catch (SupportServiceException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function assign(Request $request, int $id)
    {
        $validated = $request->validate(['assignee_id' => 'required|integer']);

        try {
            $result = $this->support->adminAssign(
                $request->session()->get('admin_auth_token'),
                $request->session()->get('admin_refresh_token'),
                $id,
                $validated,
            );
            $this->sync($request, $result);
            if (($result['status'] ?? 0) === 200) {
                return redirect()->route('admin.support.show', $id)->with('success', 'Ticket assigned.');
            }

            return back()->with('error', $result['body']['message'] ?? 'Could not assign ticket.');
        } catch (SupportServiceException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function status(Request $request, int $id)
    {
        $validated = $request->validate(['status' => 'required|in:open,assigned,waiting_on_requester,resolved,closed']);

        try {
            $result = $this->support->adminStatus(
                $request->session()->get('admin_auth_token'),
                $request->session()->get('admin_refresh_token'),
                $id,
                $validated,
            );
            $this->sync($request, $result);
            if (($result['status'] ?? 0) === 200) {
                return redirect()->route('admin.support.show', $id)->with('success', 'Status updated.');
            }

            return back()->with('error', $result['body']['message'] ?? 'Could not update status.');
        } catch (SupportServiceException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * @param  array{refreshed_token?:string,refreshed_refresh_token?:string}  $result
     */
    private function sync(Request $request, array $result): void
    {
        if (! empty($result['refreshed_token'])) {
            $request->session()->put('admin_auth_token', $result['refreshed_token']);
        }
        if (! empty($result['refreshed_refresh_token'])) {
            $request->session()->put('admin_refresh_token', $result['refreshed_refresh_token']);
        }
    }
}
