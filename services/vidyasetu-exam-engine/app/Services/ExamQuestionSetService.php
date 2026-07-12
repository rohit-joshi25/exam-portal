<?php

namespace App\Services;

use App\Models\Exam;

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
}
