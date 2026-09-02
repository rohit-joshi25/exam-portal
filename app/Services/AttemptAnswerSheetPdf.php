<?php

namespace App\Services;

use App\Models\ExamAttempt;
use App\Models\Question;
use Barryvdh\DomPDF\Facade\Pdf;

class AttemptAnswerSheetPdf
{
    /**
     * @return array{binary:string,filename:string}|null
     */
    public function make(ExamAttempt $attempt): ?array
    {
        $attempt->loadMissing(['user', 'exam.school', 'answers']);
        $exam = $attempt->exam;
        $student = $attempt->user;

        if (! $exam || ! $student || $exam->exam_type === 'mock') {
            return null;
        }

        $questionIds = $this->resolveQuestionIds($attempt);
        if ($questionIds === []) {
            return null;
        }

        $byId = Question::query()->whereIn('id', $questionIds)->get()->keyBy('id');
        $answerKey = is_array($exam->answer_key) ? $exam->answer_key : [];

        $rows = collect($questionIds)->map(function ($qid, $index) use ($byId, $attempt, $answerKey) {
            $question = $byId->get((int) $qid);
            if (! $question) {
                return null;
            }

            $studentAnswer = $attempt->answers->firstWhere('question_id', $question->id);
            $selected = strtoupper(trim((string) ($studentAnswer->selected_option ?? '')));
            $correct = strtoupper(trim((string) (
                $answerKey[(string) $question->id]
                ?? $answerKey[$question->id]
                ?? $question->correct_option
                ?? ''
            )));

            $isCorrect = $selected !== '' && $correct !== '' && $this->optionsMatch($selected, $correct);

            $optionImages = [];
            foreach (['A', 'B', 'C', 'D'] as $letter) {
                $col = 'option_'.strtolower($letter).'_image';
                $optionImages[$letter] = public_storage_data_uri($question->{$col} ?? null);
            }

            return [
                'number' => $index + 1,
                'text' => (string) ($question->question_text ?: $question->question_text_hi ?: ''),
                'image' => public_storage_data_uri($question->question_image ?? null),
                'type' => (string) ($question->type ?? 'mcq'),
                'marks' => $question->marks,
                'marks_awarded' => $studentAnswer->marks_awarded ?? null,
                'selected' => $selected !== '' ? $selected : '—',
                'correct' => $correct !== '' ? $correct : '—',
                'is_correct' => $isCorrect,
                'answered' => $studentAnswer !== null && $selected !== '',
                'explanation' => (string) ($question->explanation ?? ''),
                'options' => [
                    'A' => $question->option_a,
                    'B' => $question->option_b,
                    'C' => $question->option_c,
                    'D' => $question->option_d,
                ],
                'option_images' => $optionImages,
            ];
        })->filter()->values();

        $pdf = Pdf::loadView('pdf.result_answer_sheet', [
            'attempt' => $attempt,
            'exam' => $exam,
            'student' => $student,
            'school' => $exam->school,
            'rows' => $rows,
        ])->setPaper('a4')->setOption('isRemoteEnabled', true);

        $safeName = preg_replace('/[^A-Za-z0-9_-]+/', '_', (string) $student->name) ?: 'student';
        $filename = sprintf('result_%s_attempt_%d.pdf', $safeName, (int) $attempt->id);

        return [
            'binary' => $pdf->output(),
            'filename' => $filename,
        ];
    }

    private function optionsMatch(string $selected, string $correct): bool
    {
        $norm = static function (string $value): string {
            $parts = preg_split('#[,\s|/;]+#', strtoupper(trim($value))) ?: [];
            $parts = array_values(array_filter(array_map('trim', $parts)));
            sort($parts);

            return implode(',', $parts);
        };

        return $norm($selected) === $norm($correct);
    }

    /**
     * @return list<int>
     */
    private function resolveQuestionIds(ExamAttempt $attempt): array
    {
        $order = $attempt->question_order;

        if (is_string($order)) {
            $decoded = json_decode($order, true);
            $order = is_array($decoded) ? $decoded : [];
        }

        if (! is_array($order) || $order === []) {
            $order = $attempt->answers->pluck('question_id')->all();
        }

        return collect($order)
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->unique()
            ->values()
            ->all();
    }
}
