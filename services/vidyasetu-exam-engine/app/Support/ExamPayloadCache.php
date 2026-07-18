<?php

namespace App\Support;

use App\Models\Exam;
use App\Models\Question;
use App\Services\ExamQuestionSetService;
use App\Services\QuestionBankClient;
use Illuminate\Support\Facades\Cache;

class ExamPayloadCache
{
    private const TTL_SECONDS = 3600;

    public static function key(int $examId): string
    {
        return "exam_payload:{$examId}";
    }

    public static function getOrWarm(Exam $exam): array
    {
        return Cache::remember(
            static::key($exam->id),
            now()->addSeconds(self::TTL_SECONDS),
            fn () => static::buildPayload($exam)
        );
    }

    public static function warm(Exam $exam): array
    {
        $payload = static::buildPayload($exam);
        Cache::put(static::key($exam->id), $payload, now()->addSeconds(self::TTL_SECONDS));

        return $payload;
    }

    public static function forget(int $examId): void
    {
        Cache::forget(static::key($examId));
    }

    private static function buildPayload(Exam $exam): array
    {
        $questionIds = app(ExamQuestionSetService::class)->allQuestionIds($exam);
        if ($questionIds === []) {
            return [];
        }

        $questions = static::loadQuestions($questionIds, (int) ($exam->school_id ?? 0));

        return collect($questionIds)
            ->map(function (int $questionId) use ($questions) {
                $question = $questions[$questionId] ?? null;
                if (! $question) {
                    return null;
                }

                return [
                    'id' => (int) ($question['id'] ?? $questionId),
                    'text' => $question['question_text'] ?? $question['text'] ?? null,
                    'text_hi' => $question['question_text_hi'] ?? $question['text_hi'] ?? null,
                    'language' => $question['language'] ?? 'en',
                    'type' => $question['type'] ?? null,
                    'marks' => $question['marks'] ?? null,
                    'correct_option' => $question['correct_option'] ?? null,
                    'options' => collect(['A', 'B', 'C', 'D'])
                        ->map(function (string $id) use ($question) {
                            $key = strtolower($id);
                            $text = $question['option_'.$key] ?? null;
                            $textHi = $question['option_'.$key.'_hi'] ?? null;

                            if (! filled($text) && ! filled($textHi)) {
                                return null;
                            }

                            return [
                                'id' => $id,
                                'text' => $text,
                                'text_hi' => $textHi,
                            ];
                        })
                        ->filter()
                        ->values()
                        ->all(),
                ];
            })
            ->filter()
            ->values()
            ->all();
    }

    /**
     * @param  list<int>  $questionIds
     * @return array<int, array<string, mixed>>
     */
    private static function loadQuestions(array $questionIds, int $schoolId): array
    {
        $client = app(QuestionBankClient::class);
        if ($client->enabled()) {
            $remote = $client->questionsByIds($questionIds, $schoolId > 0 ? $schoolId : null);
            if ($remote !== []) {
                return $remote;
            }
        }

        return Question::query()
            ->whereIn('id', $questionIds)
            ->get()
            ->keyBy('id')
            ->map(fn (Question $q) => $q->toArray())
            ->all();
    }
}
