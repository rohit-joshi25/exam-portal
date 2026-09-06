<?php

namespace App\Support;

use App\Models\Exam;
use App\Models\Question;
use App\Services\ExamQuestionSetService;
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
        $setService = app(ExamQuestionSetService::class);
        $questionIds = $setService->allQuestionIds($exam);

        if (empty($questionIds)) {
            return [];
        }

        $questions = Question::whereIn('id', $questionIds)
            ->get()
            ->keyBy('id');

        return collect($questionIds)
            ->map(function (int $questionId) use ($questions) {
                $question = $questions->get($questionId);

                if (!$question) {
                    return null;
                }

                return [
                    'id' => $question->id,
                    'text' => $question->question_text,
                    'text_hi' => $question->question_text_hi,
                    'image' => $question->question_image,
                    'language' => $question->language ?? 'en',
                    'type' => $question->type,
                    'marks' => $question->marks,
                    'correct_option' => $question->correct_option,
                    'options' => collect(['A', 'B', 'C', 'D'])
                        ->map(function (string $id) use ($question) {
                            $key = strtolower($id);
                            $text = $question->{'option_' . $key};
                            $textHi = $question->{'option_' . $key . '_hi'};
                            $image = $question->{'option_' . $key . '_image'};

                            if (!filled($text) && !filled($textHi) && !filled($image)) {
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
}
