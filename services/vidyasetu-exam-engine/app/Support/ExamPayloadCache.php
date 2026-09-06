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
        $examKey = [];
        $rawKey = $exam->answer_key ?? [];
        if (is_string($rawKey)) {
            $rawKey = json_decode($rawKey, true) ?? [];
        }
        if (is_array($rawKey)) {
            foreach ($rawKey as $qid => $option) {
                if (is_array($option)) {
                    $qid = $option['question_id'] ?? $option['id'] ?? null;
                    $option = $option['correct_option'] ?? $option['answer'] ?? null;
                }
                if ($qid === null || $option === null || $option === '') {
                    continue;
                }
                $examKey[(int) $qid] = \App\Support\OptionKeyNormalizer::normalize($option) ?? strtoupper(trim((string) $option));
            }
        }

        return collect($questionIds)
            ->map(function (int $questionId) use ($questions, $exam, $examKey) {
                $question = $questions[$questionId] ?? null;
                if (! $question) {
                    return null;
                }

                $bankCorrect = $question['correct_option'] ?? null;
                if (array_key_exists($questionId, $examKey)) {
                    $correct = $examKey[$questionId];
                } elseif ($exam->defersAnswerKey()) {
                    $correct = null;
                } else {
                    $correct = $bankCorrect;
                }

                return [
                    'id' => (int) ($question['id'] ?? $questionId),
                    'text' => $question['question_text'] ?? $question['text'] ?? null,
                    'text_hi' => $question['question_text_hi'] ?? $question['text_hi'] ?? null,
                    'image' => $question['question_image'] ?? $question['image'] ?? null,
                    'language' => $question['language'] ?? 'en',
                    'type' => $question['type'] ?? null,
                    'marks' => $question['marks'] ?? null,
                    'correct_option' => $correct,
                    'options' => collect(['A', 'B', 'C', 'D'])
                        ->map(function (string $id) use ($question) {
                            $key = strtolower($id);
                            $text = $question['option_'.$key] ?? null;
                            $textHi = $question['option_'.$key.'_hi'] ?? null;
                            $image = $question['option_'.$key.'_image'] ?? null;

                            if (! filled($text) && ! filled($textHi) && ! filled($image)) {
                                return null;
                            }

                            return [
                                'id' => $id,
                                'text' => $text,
                                'text_hi' => $textHi,
                                'image' => $image,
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
