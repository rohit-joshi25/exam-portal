<?php

namespace App\Services;

use App\Models\Exam;
use App\Models\ExamAttempt;

class ExamQuestionSetService
{
    public static function setCodesFromCount(int $count): array
    {
        $count = max(1, min(6, $count));

        return array_slice(range('A', 'F'), 0, $count);
    }

    public function hasQuestionsConfigured(Exam $exam): bool
    {
        if ($exam->use_question_sets) {
            $sets = $exam->question_sets ?? [];
            if (! is_array($sets)) {
                return false;
            }

            foreach ($exam->activeSetCodes() as $code) {
                if (empty($sets[$code]) || ! is_array($sets[$code])) {
                    return false;
                }
            }

            return count($exam->activeSetCodes()) > 0;
        }

        $selected = $exam->selected_questions ?? [];

        return is_array($selected) && count($selected) > 0;
    }

    public function allQuestionIds(Exam $exam): array
    {
        if ($exam->use_question_sets) {
            return collect($exam->question_sets ?? [])
                ->flatten()
                ->map(fn ($id) => (int) $id)
                ->filter()
                ->unique()
                ->values()
                ->all();
        }

        $ids = $exam->selected_questions ?? [];
        if (is_string($ids)) {
            $ids = json_decode($ids, true) ?? [];
        }

        return collect($ids)->map(fn ($id) => (int) $id)->filter()->values()->all();
    }

    public function questionIdsForSet(Exam $exam, string $setCode): array
    {
        $sets = $exam->question_sets ?? [];

        return collect($sets[$setCode] ?? [])
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->values()
            ->all();
    }

    public function resolveSetCodeForAttempt(Exam $exam, ExamAttempt $attempt): string
    {
        if ($attempt->assigned_set_code && in_array($attempt->assigned_set_code, $exam->activeSetCodes(), true)) {
            return $attempt->assigned_set_code;
        }

        $codes = $exam->activeSetCodes();

        if ($exam->shuffle_set_assignment) {
            return $codes[array_rand($codes)];
        }

        $existingCounts = ExamAttempt::query()
            ->where('exam_id', $exam->id)
            ->whereNotNull('assigned_set_code')
            ->selectRaw('assigned_set_code, COUNT(*) as total')
            ->groupBy('assigned_set_code')
            ->pluck('total', 'assigned_set_code');

        $chosen = $codes[0];
        $lowest = PHP_INT_MAX;

        foreach ($codes as $code) {
            $count = (int) ($existingCounts[$code] ?? 0);
            if ($count < $lowest) {
                $lowest = $count;
                $chosen = $code;
            }
        }

        return $chosen;
    }

    public function resolveQuestionIdsForAttempt(Exam $exam, ExamAttempt $attempt, bool $persist = true): array
    {
        if (! $exam->use_question_sets) {
            $ids = $exam->selected_questions ?? [];
            if (is_string($ids)) {
                $ids = json_decode($ids, true) ?? [];
            }

            return collect($ids)->map(fn ($id) => (int) $id)->filter()->values()->all();
        }

        $setCode = $this->resolveSetCodeForAttempt($exam, $attempt);

        if ($persist && $attempt->assigned_set_code !== $setCode) {
            $attempt->assigned_set_code = $setCode;
            $attempt->save();
        }

        return $this->questionIdsForSet($exam, $setCode);
    }

    public function shouldShuffleQuestionOrder(Exam $exam): bool
    {
        if ($exam->use_question_sets) {
            return (bool) $exam->shuffle_within_sets;
        }

        return (bool) $exam->shuffle_questions;
    }
}
