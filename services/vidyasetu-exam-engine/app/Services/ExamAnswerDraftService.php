<?php

namespace App\Services;

use App\Models\ExamAttempt;
use App\Models\UserExamAnswer;
use App\Support\OptionKeyNormalizer;
use Illuminate\Support\Carbon;

class ExamAnswerDraftService
{
    /**
     * @param  array<string|int, mixed>  $answers
     */
    public function saveDraft(ExamAttempt $attempt, array $answers): int
    {
        if ($attempt->submitted_at || $attempt->status !== 'in_progress') {
            return 0;
        }

        $timestamp = Carbon::now();
        $saved = 0;

        foreach ($answers as $questionId => $selectedOption) {
            $questionId = (int) $questionId;
            $normalized = OptionKeyNormalizer::normalize($selectedOption);
            if ($questionId <= 0 || $normalized === null) {
                continue;
            }

            UserExamAnswer::query()->updateOrCreate(
                [
                    'attempt_id' => $attempt->id,
                    'question_id' => $questionId,
                ],
                [
                    'school_id' => $attempt->school_id,
                    'user_id' => $attempt->user_id,
                    'exam_id' => $attempt->exam_id,
                    'selected_option' => $normalized,
                    'is_correct' => 0,
                    'admin_checked' => 0,
                    'marks_awarded' => 0,
                    'updated_at' => $timestamp,
                    'created_at' => $timestamp,
                ],
            );
            $saved++;
        }

        $attempt->update(['last_activity_at' => $timestamp]);

        return $saved;
    }

    /**
     * @param  array<string|int, mixed>  $answers
     * @return array<int|string, mixed>
     */
    public function mergeForSubmit(ExamAttempt $attempt, array $answers): array
    {
        $saved = UserExamAnswer::query()
            ->where('attempt_id', $attempt->id)
            ->pluck('selected_option', 'question_id')
            ->all();

        foreach ($saved as $questionId => $selectedOption) {
            $key = is_numeric($questionId) ? (int) $questionId : $questionId;
            if (! array_key_exists($key, $answers) && ! array_key_exists((string) $key, $answers)) {
                $answers[$key] = $selectedOption;
            }
        }

        return $answers;
    }

    /**
     * @return array<int|string, mixed>
     */
    public function loadForForceSubmit(ExamAttempt $attempt): array
    {
        return UserExamAnswer::query()
            ->where('attempt_id', $attempt->id)
            ->pluck('selected_option', 'question_id')
            ->all();
    }
}
