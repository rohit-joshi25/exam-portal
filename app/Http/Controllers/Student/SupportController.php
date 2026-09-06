<?php

namespace App\Http\Controllers\Student;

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
            $result = $this->support->studentList(
                $request->session()->get('student_auth_token'),
                $request->session()->get('student_refresh_token'),
                [
                    'inbox' => $inbox,
                    'per_page' => $perPage,
                    'page' => (int) $request->query('page', 1),
                ],
            );
            $this->syncTokens($request, $result, 'student');
            if (($result['status'] ?? 0) === 200) {
                $tickets = $result['body']['tickets'] ?? [];
                $meta = array_merge($meta, $result['body']['meta'] ?? []);
            } else {
                $error = $result['body']['message'] ?? 'Unable to load tickets.';
            }
        } catch (SupportServiceException $e) {
            $error = $e->getMessage();
        }

        return view('student.support.index', compact('tickets', 'error', 'inbox', 'perPage', 'meta'));
    }

    public function create()
    {
        return view('student.support.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'category' => 'required|in:exam,registration_payment,account,platform,other',
            'subject' => 'required|string|max:180',
            'body' => 'required|string|max:5000',
        ]);

        try {
            $payload = $validated;
            $payload['attachments'] = $this->attachments->uploadFromRequest(
                $request,
                auth('student')->user()?->school_id ? (int) auth('student')->user()->school_id : null,
            );
            $result = $this->support->studentCreate(
                $request->session()->get('student_auth_token'),
                $request->session()->get('student_refresh_token'),
                $payload,
            );
            $this->syncTokens($request, $result, 'student');
            if (($result['status'] ?? 0) === 201) {
                return redirect()->route('student.support.index')->with('success', 'Ticket submitted.');
            }

            return back()->withInput()->with('error', $result['body']['message'] ?? 'Could not create ticket.');
        } catch (SupportServiceException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function show(Request $request, string $ticket)
    {
        try {
            $result = $this->support->studentShow(
                $request->session()->get('student_auth_token'),
                $request->session()->get('student_refresh_token'),
                $ticket,
            );
            $this->syncTokens($request, $result, 'student');
            if (($result['status'] ?? 0) === 404) {
                abort(404);
            }
            if (($result['status'] ?? 0) !== 200) {
                return redirect()->route('student.support.index')->with('error', $result['body']['message'] ?? 'Ticket not found.');
            }

            return view('student.support.show', [
                'ticket' => $this->attachments->withDownloadUrls($result['body']['ticket'] ?? []),
            ]);
        } catch (SupportServiceException $e) {
            return redirect()->route('student.support.index')->with('error', $e->getMessage());
        }
    }

    public function reply(Request $request, string $ticket)
    {
        $validated = $request->validate(['body' => 'required|string|max:5000']);

        try {
            $payload = $validated;
            $payload['attachments'] = $this->attachments->uploadFromRequest(
                $request,
                auth('student')->user()?->school_id ? (int) auth('student')->user()->school_id : null,
            );
            $result = $this->support->studentReply(
                $request->session()->get('student_auth_token'),
                $request->session()->get('student_refresh_token'),
                $ticket,
                $payload,
            );
            $this->syncTokens($request, $result, 'student');
            if (($result['status'] ?? 0) === 200) {
                return redirect()->route('student.support.show', SupportServiceClient::ticketSlug($ticket, $result))->with('success', 'Reply sent.');
            }

            return back()->withInput()->with('error', $result['body']['message'] ?? 'Could not send reply.');
        } catch (SupportServiceException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function close(Request $request, string $ticket)
    {
        try {
            $result = $this->support->studentClose(
                $request->session()->get('student_auth_token'),
                $request->session()->get('student_refresh_token'),
                $ticket,
            );
            $this->syncTokens($request, $result, 'student');
            if (($result['status'] ?? 0) === 200) {
                return redirect()->route('student.support.show', SupportServiceClient::ticketSlug($ticket, $result))->with('success', 'Ticket closed.');
            }

            return back()->with('error', $result['body']['message'] ?? 'Could not close ticket.');
        } catch (SupportServiceException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function reopen(Request $request, string $ticket)
    {
        try {
            $result = $this->support->studentReopen(
                $request->session()->get('student_auth_token'),
                $request->session()->get('student_refresh_token'),
                $ticket,
            );
            $this->syncTokens($request, $result, 'student');
            if (($result['status'] ?? 0) === 200) {
                return redirect()->route('student.support.show', SupportServiceClient::ticketSlug($ticket, $result))->with('success', 'Ticket reopened.');
            }

            return back()->with('error', $result['body']['message'] ?? 'Could not reopen ticket.');
        } catch (SupportServiceException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function unreadCount(Request $request)
    {
        try {
            $result = $this->support->studentUnreadCount(
                $request->session()->get('student_auth_token'),
                $request->session()->get('student_refresh_token'),
            );
            $this->syncTokens($request, $result, 'student');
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
    private function syncTokens(Request $request, array $result, string $prefix): void
    {
        if (! empty($result['refreshed_token'])) {
            $request->session()->put($prefix.'_auth_token', $result['refreshed_token']);
        }
        if (! empty($result['refreshed_refresh_token'])) {
            $request->session()->put($prefix.'_refresh_token', $result['refreshed_refresh_token']);
        }
    }
}
