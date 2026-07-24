<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\ExamMonitorBlock;
use App\Models\SuperAdmin;
use App\Models\User;
use App\Services\ExamViolationLimitService;
use App\Support\ExamMonitorAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LiveMonitorDataController extends Controller
{
    public function __construct(
        private readonly ExamViolationLimitService $violationLimits,
    ) {}

    public function show(Request $request, int $examId): JsonResponse
    {
        $actor = (string) $request->attributes->get('auth_actor', 'admin');
        /** @var Admin|SuperAdmin $authUser */
        $authUser = $request->attributes->get('auth_user');

        if ($actor === 'superadmin') {
            $exam = Exam::query()->findOrFail($examId);
            $gate = $this->authorizeSuperAdminMonitor($authUser, $exam);
            if ($gate !== null) {
                return $gate;
            }
            $allowedStudentIds = ExamMonitorAccess::superAdminStudentScope($authUser, $exam->id);
        } else {
            $exam = Exam::query()
                ->where('school_id', $authUser->school_id)
                ->findOrFail($examId);
            $gate = $this->authorizeAdminMonitor($authUser, $exam);
            if ($gate !== null) {
                return $gate;
            }
            $allowedStudentIds = ExamMonitorAccess::adminStudentScope($authUser, $exam->id);
        }

        $attempts = ExamAttempt::query()
            ->where('exam_id', $exam->id)
            ->with(['user' => function ($q) {
                if (method_exists($q->getModel(), 'withTrashed')) {
                    $q->withTrashed();
                }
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

        if ($allowedStudentIds === null) {
            $students = User::query()
                ->where('role', 'student')
                ->where('school_id', $exam->school_id)
                ->where('grade', $exam->class)
                ->orderBy('name')
                ->get();
        } else {
            $students = User::query()
                ->whereIn('id', $allowedStudentIds)
                ->orderBy('name')
                ->get();
        }

        $roster = $students->map(function (User $user) use ($attempts) {
            $attempt = $attempts->get($user->id);
            $violationCount = $attempt
                ? (int) DB::table('exam_violations')->where('attempt_id', $attempt->id)->count()
                : 0;
            $remaining = 0;

            if ($attempt && $attempt->expires_at) {
                $expiresAt = $attempt->expires_at->copy()->addSeconds($attempt->extra_time_seconds ?? 0);
                $remaining = (int) now()->diffInSeconds($expiresAt, false);
            }

            $isIdle = $attempt && $attempt->last_activity_at && now()->diffInSeconds($attempt->last_activity_at) > 30;
            if (! $attempt || $attempt->status !== 'in_progress') {
                $isIdle = false;
            }

            return [
                'id' => (int) $user->id,
                'attempt_id' => $attempt?->id,
                'student_name' => $user->name,
                'admission_number' => $user->admission_number,
                'photo' => $user->photo,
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

        return response()->json([
            'success' => true,
            'attempts' => $roster,
            'max_violations' => $this->violationLimits->resolveForExam($exam),
        ]);
    }

    private function authorizeAdminMonitor(Admin $admin, Exam $exam): ?JsonResponse
    {
        if ($admin->role === Admin::ROLE_SCHOOL_ADMIN) {
            return null;
        }

        $anyBlocksAssigned = ExamMonitorBlock::query()
            ->where('exam_id', $exam->id)
            ->where('assignee_type', Admin::class)
            ->whereNotNull('assignee_id')
            ->exists();

        if (! $anyBlocksAssigned) {
            return null;
        }

        $isAssigned = ExamMonitorBlock::query()
            ->where('exam_id', $exam->id)
            ->where('assignee_type', Admin::class)
            ->where('assignee_id', $admin->id)
            ->exists();

        if (! $isAssigned) {
            return response()->json(['success' => false, 'message' => 'You are not assigned to any monitoring block for this exam.'], 403);
        }

        return null;
    }

    private function authorizeSuperAdminMonitor(SuperAdmin $superadmin, Exam $exam): ?JsonResponse
    {
        if ($superadmin->role === SuperAdmin::ROLE_SUPERADMIN) {
            return null;
        }

        $anyBlocksAssigned = ExamMonitorBlock::query()
            ->where('exam_id', $exam->id)
            ->where('assignee_type', SuperAdmin::class)
            ->whereNotNull('assignee_id')
            ->exists();

        if (! $anyBlocksAssigned) {
            return null;
        }

        $isAssigned = ExamMonitorBlock::query()
            ->where('exam_id', $exam->id)
            ->where('assignee_type', SuperAdmin::class)
            ->where('assignee_id', $superadmin->id)
            ->exists();

        if (! $isAssigned) {
            return response()->json(['success' => false, 'message' => 'You are not assigned to any monitoring block for this exam.'], 403);
        }

        return null;
    }
}
