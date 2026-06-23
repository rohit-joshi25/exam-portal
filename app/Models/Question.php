<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Question extends Model
{
    public const LANGUAGE_EN = 'en';
    public const LANGUAGE_HI = 'hi';
    public const LANGUAGE_BILINGUAL = 'bilingual';

    public const TYPE_MCQ = 'mcq';
    public const TYPE_TRUE_FALSE = 'true_false';
    public const TYPE_SUBJECTIVE = 'subjective';
    public const TYPE_SUMMARY = 'summary';

    protected $fillable = [
        'school_id',
        'class',
        'subject',
        'topic',
        'question_text',
        'question_text_hi',
        'marks',
        'type',
        'language',
        'status',
        'passage',
        'passage_id',
        'option_a',
        'option_a_hi',
        'option_b',
        'option_b_hi',
        'option_c',
        'option_c_hi',
        'option_d',
        'option_d_hi',
        'correct_option',
        'explanation',
        'explanation_hi',
        'difficulty',
        'created_by',
    ];

    public static function languages(): array
    {
        return [
            self::LANGUAGE_EN => 'English',
            self::LANGUAGE_HI => 'Hindi',
            self::LANGUAGE_BILINGUAL => 'English + Hindi',
        ];
    }

    public static function types(): array
    {
        return [
            self::TYPE_MCQ => 'Multiple Choice (MCQ)',
            self::TYPE_TRUE_FALSE => 'True / False',
            self::TYPE_SUBJECTIVE => 'Subjective (Descriptive)',
            self::TYPE_SUMMARY => 'Comprehension / Passage',
        ];
    }

    public function hasHindiContent(): bool
    {
        return filled($this->question_text_hi)
            || filled($this->option_a_hi)
            || filled($this->option_b_hi)
            || filled($this->option_c_hi)
            || filled($this->option_d_hi);
    }

    public function localizedQuestionText(string $locale = 'en'): string
    {
        if ($locale === 'hi' && filled($this->question_text_hi)) {
            return $this->question_text_hi;
        }

        return $this->question_text ?? '';
    }

    public function localizedOption(string $key, string $locale = 'en'): ?string
    {
        $englishKey = 'option_' . strtolower($key);
        $hindiKey = $englishKey . '_hi';

        if ($locale === 'hi' && filled($this->{$hindiKey})) {
            return $this->{$hindiKey};
        }

        return $this->{$englishKey};
    }

    public function languageLabel(): string
    {
        return self::languages()[$this->language] ?? ucfirst($this->language ?? 'en');
    }

    public function typeLabel(): string
    {
        return self::types()[$this->type] ?? ucfirst(str_replace('_', ' ', $this->type ?? 'mcq'));
    }

    public function isObjectiveType(): bool
    {
        return in_array($this->type, [self::TYPE_MCQ, self::TYPE_TRUE_FALSE], true);
    }
}
