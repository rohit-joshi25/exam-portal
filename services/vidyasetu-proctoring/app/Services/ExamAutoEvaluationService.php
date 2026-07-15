<?php

namespace App\Services;

use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\Question;
use App\Models\UserExamAnswer;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ExamAutoEvaluationService
{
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

            $questions = Question::query()
                ->whereIn('id', $questionOrder)
                ->get()
                ->keyBy('id');

            $totalQuestions = count($questionOrder);
            $totalCorrect = 0;
            $totalScore = 0;
            $rows = [];
            $timestamp = Carbon::now();

            foreach ($questionOrder as $questionId) {
                $question = $questions[$questionId] ?? null;
                if (! $question) {
                    continue;
                }

                $selectedOption = $answers[$questionId] ?? ($answers[(string) $questionId] ?? null);
                $isCorrect = $selectedOption && ($selectedOption == $question->correct_option);
                $marksAwarded = 0;

                if ($selectedOption !== null) {
                    if ($isCorrect) {
                        $marksAwarded = $question->marks;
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

            // Mock = practice only (no certificate). Live = admin approval unless immediate release.
            $autoApprove = $exam->exam_type !== 'mock'
                && ($exam->result_release_mode ?? 'manual') === 'immediate';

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

            return $attempt->fresh();
        });
    }
}
