<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\SupportServiceException;
use App\Http\Controllers\Controller;
use App\Services\Support\SupportAttachmentService;
use App\Services\Support\SupportServiceClient;
use Illuminate\Http\Request;

class SupportController extends Controller
{
    public function __construct(
        private readonly SupportServiceClient $support,
        private readonly SupportAttachmentService $attachments,
    ) {}

    public function index(Request $request)
    {
        $tickets = [];
        $error = null;
        $role = auth('admin')->user()->role ?? '';
        $inbox = $request->query('inbox', 'open') === 'closed' ? 'closed' : 'open';
        $queue = $request->query('queue', $role === 'school_admin' ? 'school' : 'all');
        if (! in_array($queue, ['school', 'platform', 'all'], true)) {
            $queue = $role === 'school_admin' ? 'school' : 'all';
        }
        $perPage = (int) $request->query('per_page', 10);
        if (! in_array($perPage, [10, 25, 50], true)) {
            $perPage = 10;
        }
        $meta = [
            'current_page' => 1,
            'last_page' => 1,
            'per_page' => $perPage,
            'total' => 0,
        ];

        try {
            $filters = [
                'inbox' => $inbox,
                'per_page' => $perPage,
                'page' => (int) $request->query('page', 1),
            ];
            if ($queue !== 'all') {
                $filters['queue'] = $queue;
            }
            $result = $this->support->adminList(
                $request->session()->get('admin_auth_token'),
                $request->session()->get('admin_refresh_token'),
                $filters,
            );
            $this->sync($request, $result);
            if (($result['status'] ?? 0) === 200) {
                $tickets = $result['body']['tickets'] ?? [];
                $meta = array_merge($meta, $result['body']['meta'] ?? []);
            } else {
                $error = $result['body']['message'] ?? 'Unable to load tickets.';
            }
        } catch (SupportServiceException $e) {
            $error = $e->getMessage();
        }

        return view('admin.support.index', compact('tickets', 'error', 'role', 'inbox', 'queue', 'perPage', 'meta'));
    }

    public function create()
    {
        $role = auth('admin')->user()->role ?? '';
        if (! in_array($role, ['school_admin', 'sub_admin'], true)) {
            abort(403);
        }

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
            $payload = $validated;
            $payload['attachments'] = $this->attachments->uploadFromRequest(
                $request,
                auth('admin')->user()?->school_id ? (int) auth('admin')->user()->school_id : null,
            );
            $result = $this->support->adminCreate(
                $request->session()->get('admin_auth_token'),
                $request->session()->get('admin_refresh_token'),
                $payload,
            );
            $this->sync($request, $result);
            if (($result['status'] ?? 0) === 201) {
                return redirect()->route('admin.support.index', ['queue' => 'platform'])->with('success', 'Ticket sent to Platform Support.');
            }

            return back()->withInput()->with('error', $result['body']['message'] ?? 'Could not create ticket.');
        } catch (SupportServiceException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function show(Request $request, string $ticket)
    {
        $role = auth('admin')->user()->role ?? '';
        $assignees = [];

        try {
            $result = $this->support->adminShow(
                $request->session()->get('admin_auth_token'),
                $request->session()->get('admin_refresh_token'),
                $ticket,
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
                'ticket' => $this->attachments->withDownloadUrls($result['body']['ticket'] ?? []),
                'role' => $role,
                'assignees' => $assignees,
            ]);
        } catch (SupportServiceException $e) {
            return redirect()->route('admin.support.index')->with('error', $e->getMessage());
        }
    }

    public function reply(Request $request, string $ticket)
    {
        $validated = $request->validate(['body' => 'required|string|max:5000']);

        try {
            $payload = $validated;
            $payload['attachments'] = $this->attachments->uploadFromRequest(
                $request,
                auth('admin')->user()?->school_id ? (int) auth('admin')->user()->school_id : null,
            );
            $result = $this->support->adminReply(
                $request->session()->get('admin_auth_token'),
                $request->session()->get('admin_refresh_token'),
                $ticket,
                $payload,
            );
            $this->sync($request, $result);
            if (($result['status'] ?? 0) === 200) {
                return redirect()->route('admin.support.show', SupportServiceClient::ticketSlug($ticket, $result))->with('success', 'Reply sent.');
            }

            return back()->withInput()->with('error', $result['body']['message'] ?? 'Could not send reply.');
        } catch (SupportServiceException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function assign(Request $request, string $ticket)
    {
        $validated = $request->validate(['assignee_id' => 'required|integer']);

        try {
            $result = $this->support->adminAssign(
                $request->session()->get('admin_auth_token'),
                $request->session()->get('admin_refresh_token'),
                $ticket,
                $validated,
            );
            $this->sync($request, $result);
            if (($result['status'] ?? 0) === 200) {
                return redirect()->route('admin.support.show', SupportServiceClient::ticketSlug($ticket, $result))->with('success', 'Ticket assigned.');
            }

            return back()->with('error', $result['body']['message'] ?? 'Could not assign ticket.');
        } catch (SupportServiceException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function status(Request $request, string $ticket)
    {
        $validated = $request->validate(['status' => 'required|in:open,assigned,waiting_on_requester,resolved,closed']);

        try {
            $result = $this->support->adminStatus(
                $request->session()->get('admin_auth_token'),
                $request->session()->get('admin_refresh_token'),
                $ticket,
                $validated,
            );
            $this->sync($request, $result);
            if (($result['status'] ?? 0) === 200) {
                return redirect()->route('admin.support.show', SupportServiceClient::ticketSlug($ticket, $result))->with('success', 'Status updated.');
            }

            return back()->with('error', $result['body']['message'] ?? 'Could not update status.');
        } catch (SupportServiceException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function assignSettings(Request $request)
    {
        if ((auth('admin')->user()->role ?? '') !== 'school_admin') {
            abort(403);
        }

        $settings = [
            'mode' => 'off',
            'pool_admin_ids' => [],
            'assignees' => [],
        ];
        $error = null;

        try {
            $result = $this->support->adminAssignSettings(
                $request->session()->get('admin_auth_token'),
                $request->session()->get('admin_refresh_token'),
            );
            $this->sync($request, $result);
            if (($result['status'] ?? 0) === 200) {
                $settings = array_merge($settings, $result['body']['settings'] ?? []);
            } else {
                $error = $result['body']['message'] ?? 'Unable to load assign settings.';
            }
        } catch (SupportServiceException $e) {
            $error = $e->getMessage();
        }

        return view('admin.support.assign-settings', compact('settings', 'error'));
    }

    public function updateAssignSettings(Request $request)
    {
        if ((auth('admin')->user()->role ?? '') !== 'school_admin') {
            abort(403);
        }

        $validated = $request->validate([
            'mode' => 'required|in:off,least_open',
            'pool_admin_ids' => 'nullable|array',
            'pool_admin_ids.*' => 'integer',
        ]);

        try {
            $result = $this->support->adminUpdateAssignSettings(
                $request->session()->get('admin_auth_token'),
                $request->session()->get('admin_refresh_token'),
                [
                    'mode' => $validated['mode'],
                    'pool_admin_ids' => $validated['pool_admin_ids'] ?? [],
                ],
            );
            $this->sync($request, $result);
            if (($result['status'] ?? 0) === 200) {
                return redirect()->route('admin.support.assign-settings')->with('success', 'Ticket assign settings saved.');
            }

            $errors = $result['body']['errors'] ?? null;
            if (is_array($errors) && $errors !== []) {
                return back()->withInput()->withErrors($errors);
            }

            return back()->withInput()->with('error', $result['body']['message'] ?? 'Could not save settings.');
        } catch (SupportServiceException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function unreadCount(Request $request)
    {
        try {
            $result = $this->support->adminUnreadCount(
                $request->session()->get('admin_auth_token'),
                $request->session()->get('admin_refresh_token'),
            );
            $this->sync($request, $result);
            if (($result['status'] ?? 0) === 200) {
                return response()->json([
                    'success' => true,
                    'count' => (int) ($result['body']['count'] ?? 0),
                ]);
            }
        } catch (SupportServiceException $e) {
            // Badge stays hidden if support is down.
        }

        return response()->json(['success' => false, 'count' => 0]);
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
