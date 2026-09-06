<?php

namespace App\Services;

use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\UserExamAnswer;
use App\Support\ExamPayloadCache;
use App\Support\OptionKeyNormalizer;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ExamAutoEvaluationService
{
    public function __construct(
        private readonly ExamEventEmitter $events,
    ) {}

    public function evaluate(ExamAttempt $attempt, array $answers): ExamAttempt
    {
        if ($attempt->submitted_at) {
            return $attempt;
        }

        return $this->scoreAttempt($attempt, $answers, firstSubmit: true);
    }

    /**
     * Re-score an already-submitted attempt using the exam answer key / question keys.
     * Preserves student selected_option from DB when $answers is empty.
     */
    public function reevaluate(ExamAttempt $attempt, ?array $answers = null): ExamAttempt
    {
        if ($attempt->submitted_at === null) {
            return $attempt;
        }

        if ($answers === null) {
            $answers = UserExamAnswer::query()
                ->where('attempt_id', $attempt->id)
                ->pluck('selected_option', 'question_id')
                ->mapWithKeys(fn ($opt, $qid) => [(int) $qid => $opt])
                ->all();
        }

        return $this->scoreAttempt($attempt, $answers, firstSubmit: false, preserveApproval: true);
    }

    /**
     * @param  array<int|string, mixed>  $answers
     */
    private function scoreAttempt(
        ExamAttempt $attempt,
        array $answers,
        bool $firstSubmit,
        bool $preserveApproval = false,
    ): ExamAttempt {
        return DB::transaction(function () use ($attempt, $answers, $firstSubmit, $preserveApproval) {
            $priorApproval = $preserveApproval ? [
                'approval_status' => $attempt->approval_status,
                'approved_at' => $attempt->approved_at,
                'approved_by' => $attempt->approved_by,
            ] : null;

            $exam = Exam::query()->findOrFail($attempt->exam_id);

            $questionOrder = json_decode((string) $attempt->question_order, true);
            if (! is_array($questionOrder)) {
                $questionOrder = [];
            }

            $questionOrder = array_map('intval', $questionOrder);

            $questions = collect(ExamPayloadCache::getOrWarm($exam))->keyBy('id');
            $answerKey = $this->normalizedAnswerKey($exam);

            $totalQuestions = count($questionOrder);
            $totalCorrect = 0;
            $totalScore = 0;
            $rows = [];
            $timestamp = Carbon::now();
            $awaitingKey = $exam->defersAnswerKey() && $answerKey === [];

            foreach ($questionOrder as $questionId) {
                $question = $questions->get($questionId);
                if (! $question) {
                    continue;
                }

                $selectedOption = $answers[$questionId] ?? ($answers[(string) $questionId] ?? null);
                $selectedOption = OptionKeyNormalizer::normalize($selectedOption);
                $correctOption = $this->resolveCorrectOption($exam, $answerKey, $questionId, $question['correct_option'] ?? null);
                $correctOption = OptionKeyNormalizer::normalize($correctOption);
                $isCorrect = OptionKeyNormalizer::equals($selectedOption, $correctOption);
                $marksAwarded = 0;

                if ($selectedOption !== null && $correctOption !== null) {
                    if ($isCorrect) {
                        $marksAwarded = (float) ($question['marks'] ?? 0);
                        $totalCorrect++;
                    } elseif ($exam->negative_marking) {
                        $marksAwarded = -abs((float) $exam->negative_marks);
                    }

                    $totalScore += $marksAwarded;
                }

                $rows[] = [
                    'school_id' => $attempt->school_id,
                    'attempt_id' => $attempt->id,
                    'user_id' => $attempt->user_id,
                    'exam_id' => $attempt->exam_id,
                    'question_id' => $questionId,
                    'selected_option' => $selectedOption,
                    'is_correct' => $isCorrect ? 1 : 0,
                    'admin_checked' => 0,
                    'marks_awarded' => $marksAwarded,
                    'created_at' => $timestamp,
                    'updated_at' => $timestamp,
                ];
            }

            UserExamAnswer::query()
                ->where('attempt_id', $attempt->id)
                ->delete();

            if ($rows !== []) {
                UserExamAnswer::insert($rows);
            }

            $totalScore = max($totalScore, 0);

            $autoApprove = ! $awaitingKey
                && $exam->exam_type !== 'mock'
                && $exam->resultReleaseMode() === 'immediate';

            $payload = [
                'total_questions' => $totalQuestions,
                'total_correct' => $totalCorrect,
                'score' => $totalScore,
                'status' => $awaitingKey ? 'submitted' : 'evaluated',
                'approval_status' => $awaitingKey
                    ? 'pending'
                    : ($autoApprove ? 'approved' : 'pending'),
                'approved_at' => $autoApprove ? now() : null,
                'approved_by' => null,
            ];

            if ($firstSubmit) {
                $payload['submitted_at'] = now();
            }

            if ($preserveApproval && is_array($priorApproval) && in_array($priorApproval['approval_status'], ['approved', 'rejected'], true)) {
                $payload['approval_status'] = $priorApproval['approval_status'];
                $payload['approved_at'] = $priorApproval['approved_at'];
                $payload['approved_by'] = $priorApproval['approved_by'];
            }

            $attempt->update($payload);

            $fresh = $attempt->fresh();

            if ($firstSubmit) {
                $this->events->attemptSubmitted(
                    (int) $exam->id,
                    (int) $exam->school_id,
                    (int) $fresh->id,
                    [
                        'user_id' => $fresh->user_id,
                        'status' => $fresh->status,
                        'score' => $fresh->score,
                    ]
                );
            }

            if (
                ($payload['approval_status'] ?? null) === 'approved'
                && (! $preserveApproval || ($priorApproval['approval_status'] ?? null) !== 'approved')
            ) {
                $this->events->resultApproved($fresh);
            }

            return $fresh;
        });
    }

    /**
     * @return array<int, string>
     */
    private function normalizedAnswerKey(Exam $exam): array
    {
        $raw = $exam->answer_key ?? [];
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

    /**
     * @param  array<int, string>  $answerKey
     */
    private function resolveCorrectOption(Exam $exam, array $answerKey, int $questionId, mixed $bankCorrect): ?string
    {
        if (array_key_exists($questionId, $answerKey)) {
            $opt = $answerKey[$questionId];

            return OptionKeyNormalizer::normalize($opt);
        }

        if ($exam->defersAnswerKey()) {
            return null;
        }

        return OptionKeyNormalizer::normalize($bankCorrect);
    }
}
