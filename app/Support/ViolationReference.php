<?php

namespace App\Support;

use App\Models\ExamAttempt;
use App\Models\ExamViolation;
use Carbon\CarbonInterface;

class ViolationReference
{
    public static function forViolation(ExamViolation $violation): string
    {
        $date = ($violation->occurred_at ?? $violation->created_at ?? now())->format('Ymd');

        return sprintf('VIO-%s-%06d', $date, $violation->id);
    }

    public static function forAttemptCase(ExamAttempt $attempt): string
    {
        $date = ($attempt->started_at ?? $attempt->created_at ?? now())->format('Ymd');

        return sprintf('VRC-%s-%06d', $date, $attempt->id);
    }

    public static function assignToViolation(ExamViolation $violation): string
    {
        $reference = self::forViolation($violation);
        $violation->updateQuietly(['reference_no' => $reference]);

        return $reference;
    }

    public static function parseAttemptId(?string $reference): ?int
    {
        if (!$reference) {
            return null;
        }

        $reference = strtoupper(trim($reference));

        if (preg_match('/^VRC-\d{8}-(\d{1,6})$/', $reference, $matches)) {
            return (int) $matches[1];
        }

        if (preg_match('/^VIO-\d{8}-(\d{1,6})$/', $reference, $matches)) {
            return null;
        }

        return null;
    }
}
