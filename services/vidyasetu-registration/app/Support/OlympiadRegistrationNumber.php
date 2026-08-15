<?php

namespace App\Support;

use App\Models\Exam;
use App\Models\ExamRegistration;
use Illuminate\Support\Facades\DB;

class OlympiadRegistrationNumber
{
    /**
     * Allocate the next unique OLM-{examId}-{year}-{seq} for an exam.
     *
     * Uses max(sequence)+1 under a row lock — not count()+1 — so gaps from
     * deleted/failed rows and concurrent creates cannot reuse an existing number.
     */
    public static function generate(Exam $exam): string
    {
        $year = now()->format('Y');
        $prefix = sprintf('OLM-%d-%s-', $exam->id, $year);

        return DB::transaction(function () use ($exam, $year, $prefix) {
            $numbers = ExamRegistration::query()
                ->where('exam_id', $exam->id)
                ->whereNotNull('registration_no')
                ->where('registration_no', 'like', $prefix.'%')
                ->lockForUpdate()
                ->pluck('registration_no');

            $max = 0;
            $pattern = '/^'.preg_quote($prefix, '/').'(\d+)$/';

            foreach ($numbers as $registrationNo) {
                if (preg_match($pattern, (string) $registrationNo, $matches)) {
                    $max = max($max, (int) $matches[1]);
                }
            }

            return sprintf('OLM-%d-%s-%05d', $exam->id, $year, $max + 1);
        });
    }
}
