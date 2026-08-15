<?php

namespace App\Http\Controllers\Student;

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

        try {
            $result = $this->support->studentList(
                $request->session()->get('student_auth_token'),
                $request->session()->get('student_refresh_token'),
                $request->only('status'),
            );
            $this->syncTokens($request, $result, 'student');
            if (($result['status'] ?? 0) === 200) {
                $tickets = $result['body']['tickets'] ?? [];
            } else {
                $error = $result['body']['message'] ?? 'Unable to load tickets.';
            }
        } catch (SupportServiceException $e) {
            $error = $e->getMessage();
        }

        return view('student.support.index', compact('tickets', 'error'));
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
            $result = $this->support->studentCreate(
                $request->session()->get('student_auth_token'),
                $request->session()->get('student_refresh_token'),
                $validated,
            );
            $this->syncTokens($request, $result, 'student');
            if (($result['status'] ?? 0) === 201) {
                $id = (int) ($result['body']['ticket']['id'] ?? 0);

                return redirect()->route('student.support.show', $id)->with('success', 'Ticket submitted.');
            }

            return back()->withInput()->with('error', $result['body']['message'] ?? 'Could not create ticket.');
        } catch (SupportServiceException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function show(Request $request, int $id)
    {
        try {
            $result = $this->support->studentShow(
                $request->session()->get('student_auth_token'),
                $request->session()->get('student_refresh_token'),
                $id,
            );
            $this->syncTokens($request, $result, 'student');
            if (($result['status'] ?? 0) === 404) {
                abort(404);
            }
            if (($result['status'] ?? 0) !== 200) {
                return redirect()->route('student.support.index')->with('error', $result['body']['message'] ?? 'Ticket not found.');
            }

            return view('student.support.show', ['ticket' => $result['body']['ticket'] ?? []]);
        } catch (SupportServiceException $e) {
            return redirect()->route('student.support.index')->with('error', $e->getMessage());
        }
    }

    public function reply(Request $request, int $id)
    {
        $validated = $request->validate(['body' => 'required|string|max:5000']);

        try {
            $result = $this->support->studentReply(
                $request->session()->get('student_auth_token'),
                $request->session()->get('student_refresh_token'),
                $id,
                $validated,
            );
            $this->syncTokens($request, $result, 'student');
            if (($result['status'] ?? 0) === 200) {
                return redirect()->route('student.support.show', $id)->with('success', 'Reply sent.');
            }

            return back()->withInput()->with('error', $result['body']['message'] ?? 'Could not send reply.');
        } catch (SupportServiceException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function close(Request $request, int $id)
    {
        try {
            $result = $this->support->studentClose(
                $request->session()->get('student_auth_token'),
                $request->session()->get('student_refresh_token'),
                $id,
            );
            $this->syncTokens($request, $result, 'student');
            if (($result['status'] ?? 0) === 200) {
                return redirect()->route('student.support.show', $id)->with('success', 'Ticket closed.');
            }

            return back()->with('error', $result['body']['message'] ?? 'Could not close ticket.');
        } catch (SupportServiceException $e) {
            return back()->with('error', $e->getMessage());
        }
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
