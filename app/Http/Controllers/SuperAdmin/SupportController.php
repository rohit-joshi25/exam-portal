<?php

namespace App\Http\Controllers\SuperAdmin;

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
        $role = auth('superadmin')->user()->role ?? 'superadmin';
        $inbox = $request->query('inbox', 'open') === 'closed' ? 'closed' : 'open';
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
            $result = $this->support->superadminList(
                $request->session()->get('superadmin_auth_token'),
                $request->session()->get('superadmin_refresh_token'),
                [
                    'inbox' => $inbox,
                    'per_page' => $perPage,
                    'page' => (int) $request->query('page', 1),
                ],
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

        return view('superadmin.support.index', compact('tickets', 'error', 'inbox', 'perPage', 'meta', 'role'));
    }

    public function show(Request $request, string $ticket)
    {
        $assignees = [];
        $role = auth('superadmin')->user()->role ?? 'superadmin';

        try {
            $result = $this->support->superadminShow(
                $request->session()->get('superadmin_auth_token'),
                $request->session()->get('superadmin_refresh_token'),
                $ticket,
            );
            $this->sync($request, $result);
            if (($result['status'] ?? 0) === 404) {
                abort(404);
            }
            if (($result['status'] ?? 0) !== 200) {
                return redirect()->route('superadmin.support.index')->with('error', $result['body']['message'] ?? 'Ticket not found.');
            }

            if ($role !== 'sub_superadmin') {
                $assignResult = $this->support->superadminAssignees(
                    $request->session()->get('superadmin_auth_token'),
                    $request->session()->get('superadmin_refresh_token'),
                );
                $this->sync($request, $assignResult);
                $assignees = $assignResult['body']['assignees'] ?? [];
            }

            return view('superadmin.support.show', [
                'ticket' => $this->attachments->withDownloadUrls($result['body']['ticket'] ?? []),
                'role' => $role,
                'assignees' => $assignees,
            ]);
        } catch (SupportServiceException $e) {
            return redirect()->route('superadmin.support.index')->with('error', $e->getMessage());
        }
    }

    public function reply(Request $request, string $ticket)
    {
        $validated = $request->validate(['body' => 'required|string|max:5000']);

        try {
            $payload = $validated;
            $payload['attachments'] = $this->attachments->uploadFromRequest($request, null);
            $result = $this->support->superadminReply(
                $request->session()->get('superadmin_auth_token'),
                $request->session()->get('superadmin_refresh_token'),
                $ticket,
                $payload,
            );
            $this->sync($request, $result);
            if (($result['status'] ?? 0) === 200) {
                return redirect()->route('superadmin.support.show', SupportServiceClient::ticketSlug($ticket, $result))->with('success', 'Reply sent.');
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
            $result = $this->support->superadminAssign(
                $request->session()->get('superadmin_auth_token'),
                $request->session()->get('superadmin_refresh_token'),
                $ticket,
                $validated,
            );
            $this->sync($request, $result);
            if (($result['status'] ?? 0) === 200) {
                return redirect()->route('superadmin.support.show', SupportServiceClient::ticketSlug($ticket, $result))->with('success', 'Ticket assigned.');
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
            $result = $this->support->superadminStatus(
                $request->session()->get('superadmin_auth_token'),
                $request->session()->get('superadmin_refresh_token'),
                $ticket,
                $validated,
            );
            $this->sync($request, $result);
            if (($result['status'] ?? 0) === 200) {
                return redirect()->route('superadmin.support.show', SupportServiceClient::ticketSlug($ticket, $result))->with('success', 'Status updated.');
            }

            return back()->with('error', $result['body']['message'] ?? 'Could not update status.');
        } catch (SupportServiceException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function unreadCount(Request $request)
    {
        try {
            $result = $this->support->superadminUnreadCount(
                $request->session()->get('superadmin_auth_token'),
                $request->session()->get('superadmin_refresh_token'),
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
            $request->session()->put('superadmin_auth_token', $result['refreshed_token']);
        }
        if (! empty($result['refreshed_refresh_token'])) {
            $request->session()->put('superadmin_refresh_token', $result['refreshed_refresh_token']);
        }
    }
}
