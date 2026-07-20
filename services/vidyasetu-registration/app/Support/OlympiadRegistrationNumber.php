<?php

namespace App\Support;

use App\Models\Exam;
use App\Models\ExamRegistration;

class OlympiadRegistrationNumber
{
    public static function generate(Exam $exam): string
    {
        $count = ExamRegistration::where('exam_id', $exam->id)->count() + 1;
        $year = now()->format('Y');

        return sprintf('OLM-%d-%s-%05d', $exam->id, $year, $count);
    }
}
