<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\ExamAttempt;
use App\Models\Question;
use App\Models\UserExamAnswer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminResultController extends Controller
{
    public function attempts(Request $request): JsonResponse
    {
        /** @var Admin $admin */
        $admin = $request->attributes->get('auth_user');
        $perPage = min(100, max(1, (int) $request->input('per_page', 20)));

        $query = ExamAttempt::query()
            ->with(['exam:id,title,class,subject,school_id,exam_type', 'user:id,name,email,admission_number,grade,school_id'])
            ->where('school_id', $admin->school_id)
            ->whereNotNull('submitted_at');

        if ($request->filled('class')) {
            $query->whereHas('user', fn ($q) => $q->where('grade', $request->string('class')->toString()));
        }
        if ($request->filled('exam_id')) {
            $query->where('exam_id', $request->integer('exam_id'));
        }
        if ($request->filled('approval_status')) {
            $query->where('approval_status', $request->string('approval_status')->toString());
        }

        $attempts = $query->latest('submitted_at')->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $attempts->items(),
            'meta' => [
                'current_page' => $attempts->currentPage(),
                'last_page' => $attempts->lastPage(),
                'per_page' => $attempts->perPage(),
                'total' => $attempts->total(),
            ],
        ]);
    }

    public function showAttempt(Request $request, int $attemptId): JsonResponse
    {
        /** @var Admin $admin */
        $admin = $request->attributes->get('auth_user');

        $attempt = ExamAttempt::query()
            ->with(['user:id,name,email,admission_number,grade', 'exam:id,title,class,subject,exam_type,school_id', 'answers'])
            ->where('school_id', $admin->school_id)
            ->find($attemptId);

        if (! $attempt) {
            return response()->json(['success' => false, 'message' => 'Attempt not found.'], 404);
        }

        $questionIds = json_decode((string) $attempt->question_order, true);
        if (! is_array($questionIds) || $questionIds === []) {
            $questionIds = $attempt->answers->pluck('question_id')->filter()->values()->all();
        }

        $questions = Question::query()->whereIn('id', $questionIds)->get()->keyBy('id');
        $ordered = collect($questionIds)
            ->map(fn ($id) => $questions->get((int) $id))
            ->filter()
            ->values()
            ->map(fn (Question $q) => [
                'id' => $q->id,
                'question_text' => $q->question_text,
                'option_a' => $q->option_a,
                'option_b' => $q->option_b,
                'option_c' => $q->option_c,
                'option_d' => $q->option_d,
                'correct_option' => $q->correct_option,
                'marks' => $q->marks,
            ])
            ->all();

        return response()->json([
            'success' => true,
            'attempt' => [
                'id' => $attempt->id,
                'score' => $attempt->score,
                'status' => $attempt->status,
                'approval_status' => $attempt->approval_status,
                'submitted_at' => optional($attempt->submitted_at)?->toIso8601String(),
                'user' => $attempt->user,
                'exam' => $attempt->exam,
                'answers' => $attempt->answers->map(fn (UserExamAnswer $a) => [
                    'id' => $a->id,
                    'question_id' => $a->question_id,
                    'selected_option' => $a->selected_option,
                    'is_correct' => $a->is_correct,
                    'admin_checked' => $a->admin_checked,
                    'marks_awarded' => $a->marks_awarded,
                ])->values()->all(),
            ],
            'questions' => $ordered,
        ]);
    }

    public function markAnswerCorrect(Request $request, int $answerId): JsonResponse
    {
        return $this->markAnswer($request, $answerId, true);
    }

    public function markAnswerWrong(Request $request, int $answerId): JsonResponse
    {
        return $this->markAnswer($request, $answerId, false);
    }

    private function markAnswer(Request $request, int $answerId, bool $correct): JsonResponse
    {
        /** @var Admin $admin */
        $admin = $request->attributes->get('auth_user');

        $answer = UserExamAnswer::query()
            ->with(['question', 'attempt'])
            ->whereKey($answerId)
            ->where('school_id', $admin->school_id)
            ->first();

        if (! $answer || ! $answer->attempt) {
            return response()->json(['success' => false, 'message' => 'Answer not found.'], 404);
        }

        $marks = $correct ? (int) ($answer->question->marks ?? 0) : 0;
        $answer->update([
            'is_correct' => $correct ? 1 : 0,
            'marks_awarded' => $marks,
            'admin_checked' => 1,
        ]);

        $total = (int) $answer->attempt->answers()->sum('marks_awarded');
        $answer->attempt->update(['score' => $total]);

        return response()->json([
            'success' => true,
            'status' => $correct ? 'correct' : 'wrong',
            'marks' => $marks,
            'attempt_score' => $total,
        ]);
    }

    public function pending(Request $request): JsonResponse
    {
        /** @var Admin $admin */
        $admin = $request->attributes->get('auth_user');

        $perPage = min(100, max(1, (int) $request->input('per_page', 20)));

        $attempts = ExamAttempt::query()
            ->with(['exam:id,title,class,subject,school_id,exam_type', 'user:id,name,email,school_id'])
            ->where('school_id', $admin->school_id)
            ->where('approval_status', 'pending')
            ->whereNotNull('submitted_at')
            ->whereHas('exam', fn ($q) => $q->where('exam_type', '!=', 'mock'))
            ->latest()
            ->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $attempts->items(),
            'meta' => [
                'current_page' => $attempts->currentPage(),
                'last_page' => $attempts->lastPage(),
                'per_page' => $attempts->perPage(),
                'total' => $attempts->total(),
            ],
        ]);
    }

    public function approve(Request $request, int $attemptId): JsonResponse
    {
        return $this->setApproval($request, $attemptId, 'approved', 'Result approved successfully.');
    }

    public function reject(Request $request, int $attemptId): JsonResponse
    {
        return $this->setApproval($request, $attemptId, 'rejected', 'Result rejected.');
    }

    private function setApproval(Request $request, int $attemptId, string $status, string $message): JsonResponse
    {
        /** @var Admin $admin */
        $admin = $request->attributes->get('auth_user');

        $attempt = ExamAttempt::query()
            ->whereKey($attemptId)
            ->where('school_id', $admin->school_id)
            ->first();

        if (! $attempt) {
            return response()->json(['success' => false, 'message' => 'Attempt not found.'], 404);
        }

        if ($attempt->submitted_at === null) {
            return response()->json([
                'success' => false,
                'message' => 'Attempt has not been submitted yet.',
            ], 400);
        }

        $attempt->loadMissing('exam');
        if ($attempt->exam?->exam_type === 'mock') {
            return response()->json([
                'success' => false,
                'message' => 'Mock exam results cannot be approved.',
            ], 422);
        }

        $attempt->update([
            'approval_status' => $status,
            'approved_by' => $admin->id,
            'approved_at' => now(),
        ]);

        $attempt->refresh();

        return response()->json([
            'success' => true,
            'message' => $message,
            'attempt' => [
                'id' => $attempt->id,
                'approval_status' => $attempt->approval_status,
                'approved_by' => $attempt->approved_by,
                'approved_at' => $attempt->approved_at,
                'score' => $attempt->score,
                'status' => $attempt->status,
            ],
        ]);
    }
}
