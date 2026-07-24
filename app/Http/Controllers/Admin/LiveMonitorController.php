<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\ProctoringServiceException;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Admin;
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
        $admin = auth('admin')->user();
        $exam = Exam::where('school_id', $admin->school_id)->findOrFail($id);
        $maxViolations = app(ExamViolationLimitService::class)->resolveForExam($exam);
        
        // School admins can always access.
        if ($admin->role === Admin::ROLE_SCHOOL_ADMIN) {
            return view('admin.exams.monitor', compact('exam', 'maxViolations'));
        }

        // Check if there are any assigned blocks for this exam at all.
        $anyBlocksAssigned = \App\Models\ExamMonitorBlock::where('exam_id', $exam->id)
            ->where('assignee_type', Admin::class)
            ->whereNotNull('assignee_id')
            ->exists();

        // If no blocks are assigned to anyone, allow access for now to match existing behavior.
        if (!$anyBlocksAssigned) {
            return view('admin.exams.monitor', compact('exam', 'maxViolations'));
        }

        // If blocks ARE assigned, check if the current user is an assignee.
        $isCurrentUserAssigned = \App\Models\ExamMonitorBlock::where('exam_id', $exam->id)
            ->where('assignee_type', Admin::class)
            ->where('assignee_id', $admin->id)
            ->exists();

        if (!$isCurrentUserAssigned) {
            abort(403, 'You are not assigned to any monitoring block for this exam.');
        }
        return view('admin.exams.monitor', compact('exam', 'maxViolations'));
    }

    public function data(Request $request, $id)
    {
        $admin = auth('admin')->user();
        $exam = Exam::where('school_id', $admin->school_id)->findOrFail($id);

        $token = (string) $request->session()->get('admin_auth_token', '');
        $refresh = (string) $request->session()->get('admin_refresh_token', '');
        if ($token !== '') {
            try {
                $result = $this->proctoring->adminLiveMonitorData($token, $refresh, (int) $id);
                $this->syncTokens($request, $result);
                if (($result['status'] ?? 0) === 200 && ($result['body']['success'] ?? false)) {
                    return response()->json($this->mapLiveMonitorBody($result['body']));
                }
                if (($result['status'] ?? 0) === 403) {
                    return response()->json(['error' => $result['body']['message'] ?? 'Forbidden'], 403);
                }
            } catch (ProctoringServiceException $e) {
                // local fallback below
            }
        }

        $allowedStudentIds = ExamMonitorAccess::adminStudentScope($admin, $exam->id);
        $attempts = ExamAttempt::where('exam_id', $id)
            ->with(['user' => function ($q) {
                $q->withTrashed();
            }])
            ->select([
                'id',
                'user_id',
                'status',
                'started_at',
                'expires_at',
                'last_activity_at',
                'extra_time_seconds',
                'terminated_reason'
            ])
            ->get()
            ->keyBy('user_id');

        if ($allowedStudentIds === null) {
            $students = User::where('role', 'student')
                ->where('school_id', $exam->school_id)
                ->where('grade', $exam->class)
                ->orderBy('name')
                ->get();
        } else {
            $students = User::whereIn('id', $allowedStudentIds)
                ->orderBy('name')
                ->get();
        }

        $roster = $students->map(function ($user) use ($attempts) {
            $attempt = $attempts->get($user->id);
            $violationCount = $attempt ? DB::table('exam_violations')->where('attempt_id', $attempt->id)->count() : 0;
            $remaining = 0;

            if ($attempt && $attempt->expires_at) {
                $expiresAt = $attempt->expires_at->copy()->addSeconds($attempt->extra_time_seconds ?? 0);
                $remaining = (int) now()->diffInSeconds($expiresAt, false);
            }

            $isIdle = $attempt && $attempt->last_activity_at && now()->diffInSeconds($attempt->last_activity_at) > 30;
            if (!$attempt || $attempt->status !== 'in_progress') {
                $isIdle = false;
            }

            return [
                'id' => $user->id,
                'attempt_id' => $attempt?->id,
                'student_name' => $user->name,
                'admission_number' => $user->admission_number,
                'photo_url' => public_storage_url($user->photo),
                'status' => $attempt?->status ?? 'not_started',
                'started_at' => $attempt?->started_at?->format('H:i:s'),
                'remaining_seconds' => max(0, $remaining),
                'last_activity_ago' => $attempt?->last_activity_at ? now()->diffInSeconds($attempt->last_activity_at) : null,
                'is_idle' => $isIdle,
                'violation_count' => $violationCount,
                'terminated_reason' => $attempt?->terminated_reason,
                'has_started' => (bool) $attempt,
            ];
        })->values();

        $maxViolations = app(ExamViolationLimitService::class)->resolveForExam($exam);

        return response()->json([
            'attempts' => $roster,
            'max_violations' => $maxViolations,
        ]);
    }

    public function requestStream(Request $request, $attemptId)
    {
        $admin = auth('admin')->user();
        $attempt = ExamAttempt::where('school_id', $admin->school_id)->findOrFail($attemptId);

        abort_unless(ExamMonitorAccess::canAdminAccessAttempt($admin, $attempt), 403, 'You are not assigned to this student.');

        try {
            $result = $this->proctoring->adminRequestStream(
                $request->session()->get('admin_auth_token'),
                $request->session()->get('admin_refresh_token'),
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
            $result = $this->proctoring->adminViewerSignal(
                $request->session()->get('admin_auth_token'),
                $request->session()->get('admin_refresh_token'),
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
            $result = $this->proctoring->adminPollViewer(
                $request->session()->get('admin_auth_token'),
                $request->session()->get('admin_refresh_token'),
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
            $result = $this->proctoring->adminLivekitToken(
                $request->session()->get('admin_auth_token'),
                $request->session()->get('admin_refresh_token'),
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
            $request->session()->put('admin_auth_token', $result['refreshed_token']);
        }
        if (! empty($result['refreshed_refresh_token'])) {
            $request->session()->put('admin_refresh_token', $result['refreshed_refresh_token']);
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
