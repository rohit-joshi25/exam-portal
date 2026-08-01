<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Exceptions\ProctoringServiceException;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\SuperAdmin;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use App\Support\ExamMonitorAccess;
use App\Services\ExamViolationLimitService;
use App\Services\Proctoring\ProctoringServiceClient;

class LiveMonitorController extends Controller
{
    public function __construct(
        private readonly ProctoringServiceClient $proctoring,
    ) {}
    public function index($id)
    {
        $exam = Exam::with('school')->findOrFail($id);
        $superadmin = auth('superadmin')->user();
        $maxViolations = app(ExamViolationLimitService::class)->resolveForExam($exam);

        // Super admins (main role) can always access.
        if ($superadmin->role === SuperAdmin::ROLE_SUPERADMIN) {
            return view('superadmin.exams.monitor', compact('exam', 'maxViolations'));
        }

        // For sub-superadmins, check assignments.
        $anyBlocksAssigned = \App\Models\ExamMonitorBlock::where('exam_id', $exam->id)
            ->where('assignee_type', SuperAdmin::class)
            ->whereNotNull('assignee_id')
            ->exists();

        // If no blocks are assigned to anyone, allow access to match existing behavior.
        if (!$anyBlocksAssigned) {
            return view('superadmin.exams.monitor', compact('exam', 'maxViolations'));
        }

        // If blocks ARE assigned, check if the current user is an assignee.
        $isCurrentUserAssigned = \App\Models\ExamMonitorBlock::where('exam_id', $exam->id)
            ->where('assignee_type', SuperAdmin::class)
            ->where('assignee_id', $superadmin->id)
            ->exists();

        if (!$isCurrentUserAssigned) {
            abort(403, 'You are not assigned to any monitoring block for this exam.');
        }
        return view('superadmin.exams.monitor', compact('exam', 'maxViolations'));
    }

    public function data(Request $request, $id)
    {
        $superadmin = auth('superadmin')->user();
        $exam = Exam::findOrFail($id);

        $token = (string) $request->session()->get('superadmin_auth_token', '');
        $refresh = (string) $request->session()->get('superadmin_refresh_token', '');
        if ($token !== '') {
            try {
                $result = $this->proctoring->superAdminLiveMonitorData($token, $refresh, (int) $id);
                $this->syncTokens($request, $result);
                if (($result['status'] ?? 0) === 200 && ($result['body']['success'] ?? false)) {
                    return response()->json($this->mapLiveMonitorBody($result['body']));
                }
                if (($result['status'] ?? 0) === 403) {
                    return response()->json(['error' => $result['body']['message'] ?? 'Forbidden'], 403);
                }
            } catch (ProctoringServiceException $e) {
                return response()->json(['error' => $e->getMessage()], 503);
            }
        }

        return response()->json(['error' => 'Proctoring session token missing or live monitor unavailable.'], 503);
    }

    public function requestStream(Request $request, $attemptId)
    {
        $superadmin = auth('superadmin')->user();
        $attempt = ExamAttempt::findOrFail($attemptId);

        abort_unless(ExamMonitorAccess::canSuperAdminAccessAttempt($superadmin, $attempt), 403, 'You are not assigned to this student.');

        try {
            $result = $this->proctoring->superAdminRequestStream(
                $request->session()->get('superadmin_auth_token'),
                $request->session()->get('superadmin_refresh_token'),
                (int) $attemptId,
                ['session_id' => $request->input('session_id')],
            );
        } catch (ProctoringServiceException $e) {
            return response()->json(['error' => 'Proctoring service unavailable.'], 503);
        }

        $this->syncTokens($request, $result);

        return response()->json($result['body'] ?? ['error' => 'Unable to request stream'], (int) ($result['status'] ?? 500));
    }

    public function viewerSignal(Request $request, $streamId)
    {
        try {
            $result = $this->proctoring->superAdminViewerSignal(
                $request->session()->get('superadmin_auth_token'),
                $request->session()->get('superadmin_refresh_token'),
                (int) $streamId,
                [
                    'type' => $request->input('type'),
                    'payload' => $request->input('payload'),
                ],
            );
        } catch (ProctoringServiceException $e) {
            return response()->json(['status' => 'error'], 503);
        }

        $this->syncTokens($request, $result);

        return response()->json($result['body'] ?? ['status' => 'error'], (int) ($result['status'] ?? 500));
    }

    public function pollViewer(Request $request, $streamId)
    {
        try {
            $result = $this->proctoring->superAdminPollViewer(
                $request->session()->get('superadmin_auth_token'),
                $request->session()->get('superadmin_refresh_token'),
                (int) $streamId,
            );
        } catch (ProctoringServiceException $e) {
            return response()->json(['offer' => null, 'ice_candidates' => null], 503);
        }

        $this->syncTokens($request, $result);

        return response()->json($result['body'] ?? ['offer' => null, 'ice_candidates' => null], (int) ($result['status'] ?? 500));
    }

    public function livekitToken(Request $request, $attemptId)
    {
        try {
            $result = $this->proctoring->superAdminLivekitToken(
                $request->session()->get('superadmin_auth_token'),
                $request->session()->get('superadmin_refresh_token'),
                (int) $attemptId,
            );
        } catch (ProctoringServiceException $e) {
            return response()->json(['enabled' => false, 'error' => 'Proctoring service unavailable.'], 503);
        }

        $this->syncTokens($request, $result);

        return response()->json($result['body'] ?? ['enabled' => false], (int) ($result['status'] ?? 500));
    }

    /**
     * @param  array{refreshed_token?:string,refreshed_refresh_token?:string}  $result
     */
    private function syncTokens(Request $request, array $result): void
    {
        if (! empty($result['refreshed_token'])) {
            $request->session()->put('superadmin_auth_token', $result['refreshed_token']);
        }
        if (! empty($result['refreshed_refresh_token'])) {
            $request->session()->put('superadmin_refresh_token', $result['refreshed_refresh_token']);
        }
    }

    /**
     * @param  array<string, mixed>  $body
     * @return array{attempts:mixed,max_violations:mixed}
     */
    private function mapLiveMonitorBody(array $body): array
    {
        $attempts = collect($body['attempts'] ?? [])->map(function ($row) {
            $row = (array) $row;
            $row['photo_url'] = public_storage_url($row['photo'] ?? null);
            unset($row['photo']);

            return $row;
        })->values();

        return [
            'attempts' => $attempts,
            'max_violations' => $body['max_violations'] ?? null,
        ];
    }
}
