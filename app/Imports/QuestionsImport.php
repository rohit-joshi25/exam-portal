<?php

namespace App\Imports;

use App\Models\Question;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class QuestionsImport implements ToModel, WithHeadingRow
{
    public int $imported = 0;
    public int $skipped = 0;

    protected $admin;

    public function __construct($admin)
    {
        $this->admin = $admin;
    }

    public function model(array $row)
    {
        $language = strtolower(trim($row['language'] ?? 'en'));
        if (!in_array($language, ['en', 'hi', 'bilingual'], true)) {
            $language = 'en';
        }

        $questionText = trim($row['question_text'] ?? '');
        $questionTextHi = trim($row['question_text_hi'] ?? '');

        if ($language === 'hi' && $questionTextHi === '') {
            $this->skipped++;
            return null;
        }

        if (in_array($language, ['en', 'bilingual'], true) && $questionText === '') {
            $this->skipped++;
            return null;
        }

        if (
            empty($row['class']) ||
            empty($row['subject']) ||
            empty($row['marks']) ||
            empty($row['correct_option'])
        ) {
            $this->skipped++;
            return null;
        }

        $correct = strtoupper(trim($row['correct_option']));

        if (!in_array($correct, ['A', 'B', 'C', 'D'], true)) {
            $this->skipped++;
            return null;
        }

        $this->imported++;

        return new Question([
            'school_id' => $this->admin->school_id,
            'created_by' => $this->admin->id,
            'difficulty' => $row['difficulty'] ?? 'medium',
            'class' => $row['class'],
            'subject' => $row['subject'],
            'topic' => $row['topic'] ?? null,
            'type' => 'mcq',
            'language' => $language,
            'passage_id' => null,
            'question_text' => $questionText ?: null,
            'question_text_hi' => $questionTextHi ?: null,
            'marks' => $row['marks'],
            'option_a' => $row['option_a'] ?? null,
            'option_b' => $row['option_b'] ?? null,
            'option_c' => $row['option_c'] ?? null,
            'option_d' => $row['option_d'] ?? null,
            'option_a_hi' => $row['option_a_hi'] ?? null,
            'option_b_hi' => $row['option_b_hi'] ?? null,
            'option_c_hi' => $row['option_c_hi'] ?? null,
            'option_d_hi' => $row['option_d_hi'] ?? null,
            'correct_option' => $correct,
        ]);
    }
}
