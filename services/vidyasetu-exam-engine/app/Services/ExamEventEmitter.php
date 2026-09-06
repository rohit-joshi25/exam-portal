<?php

namespace App\Services;

use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\School;
use App\Models\User;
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
        $this->emit(array_merge([
            'event' => 'exam.published',
            'exam_id' => $examId,
            'school_id' => $schoolId,
        ], $context));
    }

    public function resultApproved(ExamAttempt $attempt): void
    {
        $attempt->loadMissing(['user', 'exam']);
        $user = $attempt->user;
        $exam = $attempt->exam;
        if (! $user || ! $exam || $exam->exam_type === 'mock') {
            return;
        }

        // Prefer BFF so answer-sheet PDF is generated and attached to result mail.
        $bff = rtrim((string) config('exam.frontend_notify_url', ''), '/');
        if ($bff !== '') {
            $endpoint = $bff.'/api/internal/attempts/'.((int) $attempt->id).'/notify-result';
            $key = (string) config('exam.internal_service_key', '');
            $attemptId = (int) $attempt->id;

            dispatch(function () use ($endpoint, $key, $attemptId) {
                try {
                    $request = Http::timeout(90)->acceptJson()->asJson();
                    if ($key !== '') {
                        $request = $request->withHeaders(['X-OEMS-Internal-Key' => $key]);
                    }
                    $response = $request->post($endpoint, []);
                    if (! $response->successful()) {
                        Log::warning('BFF result notify failed', [
                            'attempt_id' => $attemptId,
                            'status' => $response->status(),
                            'body' => $response->body(),
                        ]);
                    }
                } catch (\Throwable $e) {
                    Log::warning('BFF result notify failed', [
                        'attempt_id' => $attemptId,
                        'message' => $e->getMessage(),
                    ]);
                }
            })->afterResponse();

            return;
        }

        $schoolName = School::query()->whereKey($exam->school_id)->value('name');

        $this->emit([
            'event' => 'result.approved',
            'exam_id' => (int) $exam->id,
            'attempt_id' => (int) $attempt->id,
            'school_id' => (int) $exam->school_id,
            'exam_title' => (string) $exam->title,
            'subject' => (string) ($exam->subject ?? ''),
            'class' => (string) ($exam->class ?? ''),
            'score' => $attempt->score,
            'total_marks' => $exam->total_marks,
            'pass_marks' => $exam->pass_marks,
            'school_name' => (string) ($schoolName ?: config('app.name')),
            'recipients' => [[
                'user_id' => (int) $user->id,
                'email' => (string) ($user->email ?? ''),
                'name' => (string) ($user->name ?? 'Student'),
            ]],
        ]);
    }

    /**
     * @param  array<string, mixed>  $context
     */
    public function attemptSubmitted(int $examId, int $schoolId, int $attemptId, array $context = []): void
    {
        $this->emit(array_merge([
            'event' => 'attempt.submitted',
            'exam_id' => $examId,
            'school_id' => $schoolId,
            'attempt_id' => $attemptId,
        ], $context));
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function emit(array $payload): void
    {
        $payload['occurred_at'] = $payload['occurred_at'] ?? now()->toIso8601String();

        Log::info((string) ($payload['event'] ?? 'exam.event'), $payload);

        $url = rtrim((string) config('exam.notification_service_url', ''), '/');
        if ($url === '') {
            return;
        }

        $endpoint = $url.'/api/v1/events';
        $key = (string) config('exam.internal_service_key', '');

        dispatch(function () use ($endpoint, $key, $payload) {
            try {
                $request = Http::timeout(5)->acceptJson()->asJson();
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
