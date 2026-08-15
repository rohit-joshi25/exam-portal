<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class QuestionBankClient
{
    public function enabled(): bool
    {
        return filter_var(config('exam.question_bank_enabled', false), FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * @param  list<int>  $ids
     * @return array<int, array<string, mixed>> keyed by id
     */
    public function questionsByIds(array $ids, ?int $schoolId = null): array
    {
        if ($ids === []) {
            return [];
        }

        if ($schoolId === null || $schoolId <= 0) {
            Log::warning('Question bank by-ids skipped: school_id required');

            return [];
        }

        try {
            $payload = [
                'ids' => array_values($ids),
                'school_id' => $schoolId,
                'include_answers' => true,
            ];

            $response = Http::timeout((int) config('exam.question_bank_timeout', 15))
                ->acceptJson()
                ->withHeaders([
                    'X-OEMS-Internal-Key' => (string) config('exam.internal_service_key'),
                ])
                ->post(rtrim((string) config('exam.question_bank_url'), '/').'/api/v1/internal/questions/by-ids', $payload);

            if (! $response->successful()) {
                Log::warning('Question bank by-ids failed', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                return [];
            }

            $rows = $response->json('data') ?? [];
            $keyed = [];
            foreach ($rows as $row) {
                if (isset($row['id'])) {
                    $keyed[(int) $row['id']] = $row;
                }
            }

            return $keyed;
        } catch (ConnectionException $e) {
            Log::warning('Question bank unreachable', ['message' => $e->getMessage()]);

            return [];
        }
    }
}
