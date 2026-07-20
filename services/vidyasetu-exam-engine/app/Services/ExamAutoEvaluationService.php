<?php

namespace App\Services;

use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\UserExamAnswer;
use App\Support\ExamPayloadCache;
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

        return DB::transaction(function () use ($attempt, $answers) {
            $exam = Exam::query()->findOrFail($attempt->exam_id);

            $questionOrder = json_decode((string) $attempt->question_order, true);
            if (! is_array($questionOrder)) {
                $questionOrder = [];
            }

            $questionOrder = array_map('intval', $questionOrder);

            // Prefer Redis/question-bank payload (includes correct_option); falls back to local Question rows.
            $questions = collect(ExamPayloadCache::getOrWarm($exam))->keyBy('id');

            $totalQuestions = count($questionOrder);
            $totalCorrect = 0;
            $totalScore = 0;
            $rows = [];
            $timestamp = Carbon::now();

            foreach ($questionOrder as $questionId) {
                $question = $questions->get($questionId);
                if (! $question) {
                    continue;
                }

                $selectedOption = $answers[$questionId] ?? ($answers[(string) $questionId] ?? null);
                $correctOption = $question['correct_option'] ?? null;
                $isCorrect = $selectedOption && $correctOption && ((string) $selectedOption === (string) $correctOption);
                $marksAwarded = 0;

                if ($selectedOption !== null) {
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

            // Mock = practice only. Live = admin approval unless rules.result_release_mode = immediate.
            $autoApprove = $exam->exam_type !== 'mock'
                && $exam->resultReleaseMode() === 'immediate';

            $attempt->update([
                'total_questions' => $totalQuestions,
                'total_correct' => $totalCorrect,
                'score' => $totalScore,
                'submitted_at' => now(),
                'status' => 'evaluated',
                'approval_status' => $autoApprove ? 'approved' : 'pending',
                'approved_at' => $autoApprove ? now() : null,
                'approved_by' => null,
            ]);

            $fresh = $attempt->fresh();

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

            return $fresh;
        });
    }
}
