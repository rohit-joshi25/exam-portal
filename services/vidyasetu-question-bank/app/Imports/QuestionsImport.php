<?php

namespace App\Imports;

use App\Models\Question;

class QuestionsImport
{
    public int $imported = 0;

    public int $skipped = 0;

    private int $processedRows = 0;

    public function __construct(
        protected object $admin,
        protected int $maxRows = 2000,
    ) {}

    /**
     * Import a CSV file (header row required).
     */
    public function importPath(string $path): void
    {
        $handle = fopen($path, 'r');
        if ($handle === false) {
            return;
        }

        // Skip UTF-8 BOM if present
        $bom = fread($handle, 3);
        if ($bom !== "\xEF\xBB\xBF") {
            rewind($handle);
        }

        $headers = fgetcsv($handle);
        if (! is_array($headers)) {
            fclose($handle);

            return;
        }
        $headers = array_map(fn ($h) => strtolower(trim((string) $h)), $headers);

        while (($row = fgetcsv($handle)) !== false) {
            if (count(array_filter($row, fn ($v) => trim((string) $v) !== '')) === 0) {
                continue;
            }

            $this->assertWithinRowLimit();

            $assoc = [];
            foreach ($headers as $i => $key) {
                $assoc[$key] = $row[$i] ?? null;
            }
            $model = $this->mapRow($assoc);
            if ($model !== null) {
                $model->save();
            }
        }

        fclose($handle);
    }

    public function assertWithinRowLimit(): void
    {
        $this->processedRows++;
        if ($this->processedRows > $this->maxRows) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'file' => "Import exceeds the maximum of {$this->maxRows} data rows.",
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $row
     */
    public function mapRow(array $row): ?Question
    {
        $language = strtolower(trim($row['language'] ?? 'en'));
        if (! in_array($language, ['en', 'hi', 'bilingual'], true)) {
            $language = 'en';
        }

        $questionText = trim((string) ($row['question_text'] ?? ''));
        $questionTextHi = trim((string) ($row['question_text_hi'] ?? ''));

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

        $correct = strtoupper(trim((string) $row['correct_option']));

        if (! in_array($correct, ['A', 'B', 'C', 'D'], true)) {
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
