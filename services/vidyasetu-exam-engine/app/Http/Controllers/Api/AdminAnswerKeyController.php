<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Services\ExamAutoEvaluationService;
use App\Services\ExamQuestionSetService;
use App\Support\ExamPayloadCache;
use App\Support\OptionKeyNormalizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminAnswerKeyController extends Controller
{
    public function __construct(
        private readonly ExamAutoEvaluationService $evaluator,
        private readonly ExamQuestionSetService $questionSets,
    ) {}

    public function show(Request $request, Exam $exam): JsonResponse
    {
        $admin = $this->admin($request);
        if (! $this->ownsExam($admin, $exam)) {
            return response()->json(['success' => false, 'message' => 'Exam not found.'], 404);
        }

        $payload = ExamPayloadCache::getOrWarm($exam);
        $answerKey = $this->normalizedKey($exam->answer_key);

        $questions = collect($payload)->map(function (array $q) use ($answerKey) {
            $id = (int) ($q['id'] ?? 0);

            return [
                'id' => $id,
                'text' => $q['text'] ?? null,
                'text_hi' => $q['text_hi'] ?? null,
                'marks' => $q['marks'] ?? null,
                'type' => $q['type'] ?? null,
                'bank_correct_option' => $q['correct_option'] ?? null,
                'correct_option' => $answerKey[$id] ?? null,
                'options' => $q['options'] ?? [],
            ];
        })->values();

        return response()->json([
            'success' => true,
            'exam' => [
                'id' => $exam->id,
                'title' => $exam->title,
                'class' => $exam->class,
                'subject' => $exam->subject,
                'status' => $exam->status,
                'defer_answer_key' => (bool) $exam->defer_answer_key,
                'answer_key_uploaded_at' => $exam->answer_key_uploaded_at,
                'answer_key_count' => count($answerKey),
                'question_count' => $questions->count(),
            ],
            'questions' => $questions,
        ]);
    }

    public function update(Request $request, Exam $exam): JsonResponse
    {
        $admin = $this->admin($request);
        if (! $this->ownsExam($admin, $exam)) {
            return response()->json(['success' => false, 'message' => 'Exam not found.'], 404);
        }

        $validated = $request->validate([
            'keys' => ['required', 'array', 'min:1'],
            'keys.*.question_id' => ['required', 'integer'],
            'keys.*.correct_option' => ['required', 'string', 'max:20'],
            'defer_answer_key' => ['nullable', 'boolean'],
            're_evaluate' => ['nullable', 'boolean'],
        ]);

        $allowedIds = array_fill_keys($this->questionSets->allQuestionIds($exam), true);
        $map = [];
        foreach ($validated['keys'] as $row) {
            $qid = (int) $row['question_id'];
            if (! isset($allowedIds[$qid])) {
                return response()->json([
                    'success' => false,
                    'message' => "Question {$qid} is not part of this exam.",
                ], 422);
            }
            $normalized = OptionKeyNormalizer::normalize($row['correct_option']);
            if ($normalized === null) {
                return response()->json([
                    'success' => false,
                    'message' => "Invalid correct option for question {$qid}. Use A–D (e.g. A or A,C).",
                ], 422);
            }
            $map[$qid] = $normalized;
        }

        $exam->answer_key = $map;
        $exam->answer_key_uploaded_at = now();
        if ($request->exists('defer_answer_key')) {
            $exam->defer_answer_key = $request->boolean('defer_answer_key');
        } else {
            // Uploading a key implies this exam uses post-exam keys.
            $exam->defer_answer_key = true;
        }
        $exam->save();

        ExamPayloadCache::forget((int) $exam->id);

        $reevaluated = 0;
        if ($request->boolean('re_evaluate', true)) {
            $reevaluated = $this->reevaluateExam($exam);
        }

        return response()->json([
            'success' => true,
            'message' => 'Answer key saved.'.($reevaluated > 0 ? " Re-evaluated {$reevaluated} attempt(s)." : ''),
            'exam' => [
                'id' => $exam->id,
                'defer_answer_key' => (bool) $exam->defer_answer_key,
                'answer_key_count' => count($map),
                'answer_key_uploaded_at' => $exam->answer_key_uploaded_at,
            ],
            'reevaluated_attempts' => $reevaluated,
        ]);
    }

    public function reevaluate(Request $request, Exam $exam): JsonResponse
    {
        $admin = $this->admin($request);
        if (! $this->ownsExam($admin, $exam)) {
            return response()->json(['success' => false, 'message' => 'Exam not found.'], 404);
        }

        if (! $exam->hasAnswerKey() && ! $exam->defersAnswerKey()) {
            // Still allow re-eval from bank keys when not deferred.
        }

        if ($exam->defersAnswerKey() && ! $exam->hasAnswerKey()) {
            return response()->json([
                'success' => false,
                'message' => 'Upload the answer key before re-evaluating.',
            ], 422);
        }

        ExamPayloadCache::forget((int) $exam->id);
        $count = $this->reevaluateExam($exam);

        return response()->json([
            'success' => true,
            'message' => "Re-evaluated {$count} attempt(s).",
            'reevaluated_attempts' => $count,
        ]);
    }

    private function reevaluateExam(Exam $exam): int
    {
        $attempts = ExamAttempt::query()
            ->where('exam_id', $exam->id)
            ->where('school_id', $exam->school_id)
            ->whereNotNull('submitted_at')
            ->whereIn('status', ['submitted', 'evaluated', 'expired'])
            ->get();

        $count = 0;
        foreach ($attempts as $attempt) {
            $this->evaluator->reevaluate($attempt);
            $count++;
        }

        return $count;
    }

    /**
     * @return array<int, string>
     */
    private function normalizedKey(mixed $raw): array
    {
        if (is_string($raw)) {
            $raw = json_decode($raw, true) ?? [];
        }
        if (! is_array($raw)) {
            return [];
        }

        $out = [];
        foreach ($raw as $qid => $option) {
            if (is_array($option)) {
                $qid = $option['question_id'] ?? $option['id'] ?? null;
                $option = $option['correct_option'] ?? $option['answer'] ?? null;
            }
            if ($qid === null || $option === null || $option === '') {
                continue;
            }
            $out[(int) $qid] = strtoupper(trim((string) $option));
        }

        return $out;
    }

    private function admin(Request $request): Admin
    {
        $user = $request->attributes->get('auth_user');
        abort_unless($user instanceof Admin, 403);

        return $user;
    }

    private function ownsExam(Admin $admin, Exam $exam): bool
    {
        return (int) $exam->school_id === (int) $admin->school_id;
    }
}
