<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Exceptions\ProctoringServiceException;
use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\ExamRegistration;
use App\Models\SuperAdmin;
use App\Models\User;
use App\Services\ExamViolationLimitService;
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
        $exam = Exam::with(['school', 'schedule'])->findOrFail($id);
        $superadmin = auth('superadmin')->user();
        $maxViolations = app(ExamViolationLimitService::class)->resolveForExam($exam);

        if ($superadmin->role === SuperAdmin::ROLE_SUPERADMIN) {
            return view('superadmin.exams.monitor', compact('exam', 'maxViolations'));
        }

        $anyBlocksAssigned = \App\Models\ExamMonitorBlock::where('exam_id', $exam->id)
            ->where('assignee_type', SuperAdmin::class)
            ->whereNotNull('assignee_id')
            ->exists();

        if (! $anyBlocksAssigned) {
            return view('superadmin.exams.monitor', compact('exam', 'maxViolations'));
        }

        $isCurrentUserAssigned = \App\Models\ExamMonitorBlock::where('exam_id', $exam->id)
            ->where('assignee_type', SuperAdmin::class)
            ->where('assignee_id', $superadmin->id)
            ->exists();

        if (! $isCurrentUserAssigned) {
            abort(403, 'You are not assigned to any monitoring block for this exam.');
        }

        return view('superadmin.exams.monitor', compact('exam', 'maxViolations'));
    }

    public function data(Request $request, $id)
    {
        Exam::findOrFail($id);

        try {
            $result = $this->proctoring->superAdminLiveMonitor(
                $request->session()->get('superadmin_auth_token'),
                $request->session()->get('superadmin_refresh_token'),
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

        return $this->dataLocally(auth('superadmin')->user(), (int) $id);
    }

    public function liveKitToken(Request $request, $attemptId)
    {
        $superadmin = auth('superadmin')->user();
        $attempt = ExamAttempt::findOrFail($attemptId);
        abort_unless(ExamMonitorAccess::canSuperAdminAccessAttempt($superadmin, $attempt), 403, 'You are not assigned to this student.');

        try {
            $result = $this->proctoring->superAdminLiveKitToken(
                $request->session()->get('superadmin_auth_token'),
                $request->session()->get('superadmin_refresh_token'),
                (int) $attemptId,
            );
        } catch (ProctoringServiceException $e) {
            return response()->json(['error' => 'Proctoring service unavailable.'], 503);
        }

        $this->syncTokens($request, $result);

        return response()->json($result['body'] ?? ['error' => 'Unable to issue LiveKit token'], (int) ($result['status'] ?? 500));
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

    private function dataLocally(SuperAdmin $superadmin, int $examId)
    {
        $exam = Exam::findOrFail($examId);
        $allowedStudentIds = ExamMonitorAccess::superAdminStudentScope($superadmin, $exam->id);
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

            // Carbon signed diff can be negative for past timestamps; idle needs absolute seconds.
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
