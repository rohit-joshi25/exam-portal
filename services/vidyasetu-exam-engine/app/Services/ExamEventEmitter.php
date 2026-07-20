<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Fire-and-forget exam lifecycle events for notification/reporting consumers.
 * Exam-engine owns the state change; it does not own email delivery or PDF generation.
 */
class ExamEventEmitter
{
    /**
     * @param  array<string, mixed>  $context
     */
    public function examPublished(int $examId, int $schoolId, array $context = []): void
    {
        $this->emit('exam.published', $examId, $schoolId, $context);
    }

    /**
     * @param  array<string, mixed>  $context
     */
    public function attemptSubmitted(int $examId, int $schoolId, int $attemptId, array $context = []): void
    {
        $this->emit('attempt.submitted', $examId, $schoolId, array_merge($context, [
            'attempt_id' => $attemptId,
        ]));
    }

    /**
     * @param  array<string, mixed>  $context
     */
    private function emit(string $event, int $examId, int $schoolId, array $context): void
    {
        $payload = [
            'event' => $event,
            'exam_id' => $examId,
            'school_id' => $schoolId,
            'occurred_at' => now()->toIso8601String(),
            'context' => $context,
        ];

        Log::info($event, $payload);

        $url = rtrim((string) config('exam.notification_service_url', ''), '/');
        if ($url === '') {
            return;
        }

        $endpoint = $url.'/api/v1/events/exam';
        $key = (string) config('exam.internal_service_key', '');

        dispatch(function () use ($endpoint, $key, $payload) {
            try {
                $request = Http::timeout(2)->acceptJson()->asJson();
                if ($key !== '') {
                    $request = $request->withHeaders(['X-OEMS-Internal-Key' => $key]);
                }
                $request->post($endpoint, $payload);
            } catch (\Throwable $e) {
                Log::warning('Exam event emit failed', [
                    'event' => $payload['event'] ?? null,
                    'message' => $e->getMessage(),
                ]);
            }
        })->afterResponse();
    }
}
