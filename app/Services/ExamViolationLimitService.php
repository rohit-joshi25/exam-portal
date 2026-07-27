<?php

namespace App\Services;

use App\Models\Exam;
use App\Models\School;
use App\Services\Settings\SettingsServiceClient;

class ExamViolationLimitService
{
    public const DEFAULT_LIMIT = 3;

    public const PROCTORING_SETTINGS_KEY = 'superadmin_proctoring_settings';

    public function resolveForSchool(?School $school): int
    {
        $schoolRules = $this->decodePayload($school?->exam_rules);

        if (is_array($schoolRules) && array_key_exists('max_violations', $schoolRules) && is_numeric($schoolRules['max_violations'])) {
            return $this->clamp((int) $schoolRules['max_violations']);
        }

        return $this->platformDefault();
    }

    public function resolveForExam(Exam $exam): int
    {
        if ($exam->relationLoaded('school')) {
            return $this->resolveForSchool($exam->school);
        }

        return $this->resolveForSchool(School::find($exam->school_id));
    }

    public function platformDefault(): int
    {
        $settings = null;
        try {
            /** @var SettingsServiceClient $settingsClient */
            $settingsClient = app(SettingsServiceClient::class);
            if ($settingsClient->isEnabled()) {
                $result = $settingsClient->getKey(self::PROCTORING_SETTINGS_KEY);
                if (($result['status'] ?? 0) === 200 && ($result['body']['success'] ?? false)) {
                    $settings = $this->decodePayload($result['body']['value'] ?? null);
                }
            }
        } catch (\Throwable) {
            $settings = null;
        }

        if (is_array($settings) && isset($settings['warning_limit']) && is_numeric($settings['warning_limit'])) {
            return $this->clamp((int) $settings['warning_limit']);
        }

        return self::DEFAULT_LIMIT;
    }

    private function clamp(int $value): int
    {
        return max(0, min(20, $value));
    }

    private function decodePayload(mixed $value): ?array
    {
        while (is_string($value)) {
            $decoded = json_decode($value, true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                break;
            }

            $value = $decoded;
        }

        return is_array($value) ? $value : null;
    }
}
