<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\ExamAttempt;
use App\Models\SuperAdmin;
use App\Models\User;
use App\Services\ExamAutoEvaluationService;
use App\Services\ExamAnswerDraftService;
use App\Support\ExamMonitorAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminAttemptController extends Controller
{
    public function __construct(
        private readonly ExamAutoEvaluationService $evaluator,
        private readonly ExamAnswerDraftService $answerDrafts,
    ) {}

    public function terminate(Request $request, int $attemptId): JsonResponse
    {
        $attempt = $this->resolveAccessibleAttempt($request, $attemptId);
        if ($attempt instanceof JsonResponse) {
            return $attempt;
        }

        if ($attempt->status !== 'in_progress') {
            return response()->json([
                'success' => false,
                'message' => 'Exam not in progress.',
            ], 400);
        }

        $actor = (string) $request->attributes->get('auth_actor', 'admin');
        $reason = (string) ($request->input('reason') ?? 'Manual Action');
        $prefix = $actor === 'superadmin' ? 'Terminated by SuperAdmin: ' : 'Terminated by Admin: ';

        $attempt->update([
            'status' => 'terminated',
            'terminated_reason' => $prefix.$reason,
            'terminated_at' => now(),
            'submitted_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Attempt terminated.',
            'status' => 'terminated',
        ]);
    }

    /**
     * Force-submit: auto-evaluate with provided (or empty) answers.
     */
    public function forceSubmit(Request $request, int $attemptId): JsonResponse
    {
        $attempt = $this->resolveAccessibleAttempt($request, $attemptId);
        if ($attempt instanceof JsonResponse) {
            return $attempt;
        }

        if ($attempt->status !== 'in_progress') {
            return response()->json([
                'success' => false,
                'message' => 'Exam not in progress.',
            ], 400);
        }

        $validated = $request->validate([
            'answers' => ['nullable'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $answers = $validated['answers'] ?? [];
        if (is_string($answers)) {
            $answers = json_decode($answers, true) ?? [];
        }
        if (! is_array($answers)) {
            $answers = [];
        }

        if ($answers === []) {
            $answers = $this->answerDrafts->loadForForceSubmit($attempt);
        }

        $attempt = $this->evaluator->evaluate($attempt, $answers);

        $actor = (string) $request->attributes->get('auth_actor', 'admin');
        $reason = (string) ($validated['reason'] ?? 'Force submitted by '.($actor === 'superadmin' ? 'SuperAdmin' : 'Admin'));

        $attempt->update([
            'terminated_reason' => $reason,
            'terminated_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Attempt force-submitted and evaluated.',
            'status' => 'evaluated',
            'attempt' => [
                'id' => $attempt->id,
                'status' => $attempt->status,
                'score' => $attempt->score,
                'total_correct' => $attempt->total_correct,
                'total_questions' => $attempt->total_questions,
                'approval_status' => $attempt->approval_status,
                'submitted_at' => $attempt->submitted_at,
            ],
        ]);
    }

    public function extend(Request $request, int $attemptId): JsonResponse
    {
        $attempt = $this->resolveAccessibleAttempt($request, $attemptId);
        if ($attempt instanceof JsonResponse) {
            return $attempt;
        }

        if ($attempt->status !== 'in_progress') {
            return response()->json([
                'success' => false,
                'message' => 'Exam not in progress.',
            ], 400);
        }

        $validated = $request->validate([
            'minutes' => ['nullable', 'integer', 'min:1', 'max:180'],
        ]);

        $minutes = (int) ($validated['minutes'] ?? 5);
        $seconds = $minutes * 60;
        $attempt->increment('extra_time_seconds', $seconds);
        $attempt->refresh();

        return response()->json([
            'success' => true,
            'message' => 'Time extended.',
            'status' => 'extended',
            'added_seconds' => $seconds,
            'extra_time_seconds' => (int) ($attempt->extra_time_seconds ?? 0),
        ]);
    }

    public function reset(Request $request, int $userId, int $examId): JsonResponse
    {
        $actor = (string) $request->attributes->get('auth_actor', 'admin');
        /** @var Admin|SuperAdmin $authUser */
        $authUser = $request->attributes->get('auth_user');

        $student = User::query()
            ->whereKey($userId)
            ->where('role', 'student')
            ->first();

        if (! $student) {
            return response()->json(['success' => false, 'message' => 'Student not found.'], 404);
        }

        if ($actor === 'admin') {
            /** @var Admin $authUser */
            if ((int) $student->school_id !== (int) $authUser->school_id) {
                return response()->json(['success' => false, 'message' => 'Forbidden.'], 403);
            }
        }

        $deleted = 0;

        DB::transaction(function () use ($student, $examId, &$deleted) {
            $attempts = ExamAttempt::query()
                ->where('user_id', $student->id)
                ->where('exam_id', $examId)
                ->get();

            foreach ($attempts as $attempt) {
                $attempt->answers()->delete();
                DB::table('exam_violations')->where('attempt_id', $attempt->id)->delete();
                DB::table('exam_streams')->where('attempt_id', $attempt->id)->delete();
                $attempt->delete();
                $deleted++;
            }
        });

        return response()->json([
            'success' => true,
            'message' => 'Exam attempt reset successfully.',
            'deleted_attempts' => $deleted,
        ]);
    }

    private function resolveAccessibleAttempt(Request $request, int $attemptId): ExamAttempt|JsonResponse
    {
        $actor = (string) $request->attributes->get('auth_actor', 'admin');
        /** @var Admin|SuperAdmin $authUser */
        $authUser = $request->attributes->get('auth_user');

        $query = ExamAttempt::query()->whereKey($attemptId);

        if ($actor === 'admin') {
            /** @var Admin $authUser */
            $query->where('school_id', $authUser->school_id);
        }

        $attempt = $query->first();
        if (! $attempt) {
            return response()->json(['success' => false, 'message' => 'Attempt not found.'], 404);
        }

        $allowed = $actor === 'superadmin'
            ? ExamMonitorAccess::canSuperAdminAccessAttempt($authUser, $attempt)
            : ExamMonitorAccess::canAdminAccessAttempt($authUser, $attempt);

        if (! $allowed) {
            return response()->json([
                'success' => false,
                'message' => 'You are not assigned to this student.',
            ], 403);
        }

        return $attempt;
    }
}
