<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\ProctoringServiceException;
use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\ExamRegistration;
use App\Models\User;
use App\Services\ExamViolationLimitService;
use App\Services\ExamViolationSnapshotService;
use App\Services\Proctoring\ProctoringServiceClient;
use App\Support\ExamMonitorAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class LiveMonitorController extends Controller
{
    public function __construct(
        private readonly ProctoringServiceClient $proctoring,
    ) {}

    public function index($id)
    {
        $admin = auth('admin')->user();
        $exam = Exam::with('schedule')->where('school_id', $admin->school_id)->findOrFail($id);
        $maxViolations = app(ExamViolationLimitService::class)->resolveForExam($exam);

        if ($admin->role === Admin::ROLE_SCHOOL_ADMIN) {
            return view('admin.exams.monitor', compact('exam', 'maxViolations'));
        }

        $anyBlocksAssigned = \App\Models\ExamMonitorBlock::where('exam_id', $exam->id)
            ->where('assignee_type', Admin::class)
            ->whereNotNull('assignee_id')
            ->exists();

        if (! $anyBlocksAssigned) {
            return view('admin.exams.monitor', compact('exam', 'maxViolations'));
        }

        $isCurrentUserAssigned = \App\Models\ExamMonitorBlock::where('exam_id', $exam->id)
            ->where('assignee_type', Admin::class)
            ->where('assignee_id', $admin->id)
            ->exists();

        if (! $isCurrentUserAssigned) {
            abort(403, 'You are not assigned to any monitoring block for this exam.');
        }

        return view('admin.exams.monitor', compact('exam', 'maxViolations'));
    }

    public function data(Request $request, $id)
    {
        $admin = auth('admin')->user();
        Exam::where('school_id', $admin->school_id)->findOrFail($id);

        try {
            $result = $this->proctoring->adminLiveMonitor(
                $request->session()->get('admin_auth_token'),
                $request->session()->get('admin_refresh_token'),
                (int) $id,
            );
            $this->syncTokens($request, $result);
            $status = (int) ($result['status'] ?? 500);

            if ($status >= 200 && $status < 300) {
                return response()->json($this->normalizeLiveMonitorBody($result['body'] ?? []));
            }

            if (in_array($status, [401, 403], true)) {
                return response()->json($result['body'] ?? ['success' => false, 'message' => 'Forbidden.'], $status);
            }

            Log::warning('Proctoring live-monitor returned non-success; falling back to local', [
                'exam_id' => $id,
                'status' => $status,
            ]);
        } catch (ProctoringServiceException $e) {
            Log::warning('Proctoring live-monitor unavailable; falling back to local', [
                'exam_id' => $id,
                'message' => $e->getMessage(),
            ]);
        }

        return $this->dataLocally($admin, (int) $id);
    }

    public function liveKitToken(Request $request, $attemptId)
    {
        $admin = auth('admin')->user();
        $attempt = ExamAttempt::where('school_id', $admin->school_id)->findOrFail($attemptId);
        abort_unless(ExamMonitorAccess::canAdminAccessAttempt($admin, $attempt), 403, 'You are not assigned to this student.');

        try {
            $result = $this->proctoring->adminLiveKitToken(
                $request->session()->get('admin_auth_token'),
                $request->session()->get('admin_refresh_token'),
                (int) $attemptId,
            );
        } catch (ProctoringServiceException $e) {
            return response()->json(['error' => 'Proctoring service unavailable.'], 503);
        }

        $this->syncTokens($request, $result);

        $body = $result['body'] ?? ['error' => 'Unable to issue LiveKit token'];
        $status = (int) ($result['status'] ?? 500);

        // Session tracking is optional telemetry — never fail LiveKit Watch if the
        // proctor_monitor_sessions table/migration is missing on an environment.
        if ($status >= 200 && $status < 300 && empty($body['error'])) {
            try {
                $monitorSession = \App\Support\ProctorMonitorTime::startForAttempt($attempt, 'admin');
                $body['monitor_session_id'] = $monitorSession->id;
            } catch (\Throwable $e) {
                Log::warning('Proctor monitor session start failed; LiveKit token still issued', [
                    'attempt_id' => $attempt->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return response()->json($body, $status);
    }

    public function monitorHeartbeat(Request $request)
    {
        $request->validate(['monitor_session_id' => 'required|integer']);
        $session = \App\Support\ProctorMonitorTime::heartbeat((int) $request->input('monitor_session_id'), 'admin');
        if (! $session) {
            return response()->json(['ok' => false], 404);
        }

        return response()->json([
            'ok' => true,
            'duration_seconds' => $session->duration_seconds,
        ]);
    }

    public function monitorEnd(Request $request)
    {
        $request->validate(['monitor_session_id' => 'required|integer']);
        \App\Support\ProctorMonitorTime::end((int) $request->input('monitor_session_id'), 'admin');

        return response()->json(['ok' => true]);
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

    /**
     * @param  array<string, mixed>  $body
     * @return array{attempts:mixed,max_violations:mixed}
     */
    private function normalizeLiveMonitorBody(array $body): array
    {
        $attempts = collect($body['attempts'] ?? [])->map(function ($row) {
            if (! is_array($row)) {
                return $row;
            }
            if (! array_key_exists('photo_url', $row)) {
                $row['photo_url'] = public_storage_url($row['photo'] ?? null);
            }
            unset($row['photo']);

            return $row;
        })->values();

        return [
            'attempts' => $attempts,
            'max_violations' => $body['max_violations'] ?? 3,
        ];
    }

    private function dataLocally(Admin $admin, int $examId)
    {
        $exam = Exam::where('school_id', $admin->school_id)->findOrFail($examId);

        $allowedStudentIds = ExamMonitorAccess::adminStudentScope($admin, $exam->id);
        $attempts = ExamAttempt::where('exam_id', $examId)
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
                'terminated_reason',
            ])
            ->get()
            ->keyBy('user_id');

        $students = $this->resolveMonitorStudents($exam, $allowedStudentIds, $attempts);

        $roster = $students->map(function ($user) use ($attempts) {
            $attempt = $attempts->get($user->id);
            $violationCount = $attempt ? DB::table('exam_violations')->where('attempt_id', $attempt->id)->count() : 0;
            $remaining = 0;

            if ($attempt && $attempt->expires_at) {
                $expiresAt = $attempt->expires_at->copy()->addSeconds($attempt->extra_time_seconds ?? 0);
                $remaining = (int) now()->diffInSeconds($expiresAt, false);
            }

            // Carbon signed diff can be negative for past timestamps; idle/ago need absolute seconds.
            $lastActivityAgo = $attempt?->last_activity_at
                ? (int) abs($attempt->last_activity_at->diffInSeconds(now(), false))
                : null;
            $isIdle = $attempt
                && $attempt->status === 'in_progress'
                && $lastActivityAgo !== null
                && $lastActivityAgo > 30;

            return [
                'id' => $user->id,
                'attempt_id' => $attempt?->id,
                'student_name' => $user->name,
                'admission_number' => $user->admission_number,
                'photo_url' => public_storage_url($user->photo),
                'status' => $attempt?->status ?? 'not_started',
                'started_at' => $attempt?->started_at?->format('H:i:s'),
                'started_at_unix' => $attempt?->started_at?->timestamp,
                'remaining_seconds' => max(0, $remaining),
                'last_activity_ago' => $lastActivityAgo,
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

    /**
     * @param  Collection<int, ExamAttempt>  $attempts
     * @param  list<int>|null  $allowedStudentIds
     * @return Collection<int, User>
     */
    private function resolveMonitorStudents(Exam $exam, ?array $allowedStudentIds, Collection $attempts): Collection
    {
        if ($allowedStudentIds !== null) {
            return User::query()
                ->whereIn('id', $allowedStudentIds)
                ->orderBy('name')
                ->get();
        }

        // Olympiad: paid registrants (+ attempts). Institution: class roster.
        if ($exam->isOlympiad()) {
            $ids = ExamRegistration::query()
                ->where('exam_id', $exam->id)
                ->whereIn('payment_status', [
                    ExamRegistration::PAYMENT_PAID,
                    ExamRegistration::PAYMENT_ADMIN_PAID,
                ])
                ->whereNotNull('user_id')
                ->pluck('user_id');
        } else {
            $ids = User::query()
                ->where('role', 'student')
                ->where('school_id', $exam->school_id)
                ->where('grade', $exam->class)
                ->pluck('id');
        }

        $ids = $ids->merge($attempts->keys())->unique()->filter()->values();

        return User::query()
            ->whereIn('id', $ids)
            ->orderBy('name')
            ->get();
    }

    public function attemptViolations(Request $request, $id, $attemptId)
    {
        $admin = auth('admin')->user();
        $exam = Exam::where('school_id', $admin->school_id)->findOrFail($id);
        $attempt = ExamAttempt::with('user')->where('exam_id', $exam->id)->findOrFail($attemptId);

        $allowedStudentIds = ExamMonitorAccess::adminStudentScope($admin, (int) $exam->id);
        if ($allowedStudentIds !== null && ! in_array((int) $attempt->user_id, $allowedStudentIds, true)) {
            abort(403, 'This student is not in your monitoring block.');
        }

        $snapshots = app(ExamViolationSnapshotService::class);
        $rows = DB::table('exam_violations')
            ->where('attempt_id', $attempt->id)
            ->orderBy('occurred_at')
            ->orderBy('id')
            ->get();

        return response()->json([
            'success' => true,
            'student_name' => $attempt->user?->name,
            'admission_number' => $attempt->user?->admission_number,
            'audit_url' => route('admin.reports.violation-terminations.detail', $attempt->id),
            'violations' => $rows->map(function ($row) use ($snapshots) {
                $faceOk = $snapshots->pathAvailable($row->face_snapshot_path, $row->snapshots_expire_at);
                $screenOk = $snapshots->pathAvailable($row->screen_snapshot_path, $row->snapshots_expire_at);

                return [
                    'id' => (int) $row->id,
                    'type' => $row->type,
                    'occurred_at' => $row->occurred_at,
                    'reference_no' => $row->reference_no,
                    'face_url' => $faceOk
                        ? route('admin.reports.exams.violations.snapshot', ['violation' => $row->id, 'kind' => 'face'])
                        : null,
                    'screen_url' => $screenOk
                        ? route('admin.reports.exams.violations.snapshot', ['violation' => $row->id, 'kind' => 'screen'])
                        : null,
                ];
            })->values(),
        ]);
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
