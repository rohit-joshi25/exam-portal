<?php

namespace App\Support;

/**
 * Normalize MCQ/MSQ option keys for storage and exact-match scoring.
 * Single: "A"  Multi: "A,C" (sorted, unique, uppercase).
 */
final class OptionKeyNormalizer
{
    /**
     * @param  mixed  $value  string|array|null
     */
    public static function normalize(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        $letters = [];

        if (is_array($value)) {
            foreach ($value as $part) {
                self::collectLetters((string) $part, $letters);
            }
        } else {
            $raw = strtoupper(trim((string) $value));
            $raw = str_replace([' ', '|', '/', ';'], ',', $raw);
            if (str_contains($raw, ',')) {
                foreach (explode(',', $raw) as $part) {
                    self::collectLetters($part, $letters);
                }
            } elseif (preg_match('/^[ABCD]{2,4}$/', $raw)) {
                // Compact multi form: "AC", "ABD"
                self::collectLetters($raw, $letters, splitChars: true);
            } else {
                self::collectLetters($raw, $letters);
            }
        }

        $letters = array_values(array_unique($letters));
        sort($letters);

        if ($letters === []) {
            return null;
        }

        return implode(',', $letters);
    }

    public static function equals(mixed $selected, mixed $correct): bool
    {
        $a = self::normalize($selected);
        $b = self::normalize($correct);

        return $a !== null && $b !== null && $a === $b;
    }

    /**
     * @return list<string>
     */
    public static function toList(mixed $value): array
    {
        $normalized = self::normalize($value);
        if ($normalized === null) {
            return [];
        }

        return explode(',', $normalized);
    }

    /**
     * @param  list<string>  $letters
     */
    private static function collectLetters(string $part, array &$letters, bool $splitChars = false): void
    {
        $part = strtoupper(trim($part));
        if ($part === '') {
            return;
        }

        if ($splitChars || (strlen($part) > 1 && preg_match('/^[ABCD]+$/', $part))) {
            foreach (str_split($part) as $ch) {
                if (in_array($ch, ['A', 'B', 'C', 'D'], true)) {
                    $letters[] = $ch;
                }
            }

            return;
        }

        if (in_array($part, ['A', 'B', 'C', 'D'], true)) {
            $letters[] = $part;
        }
    }
}
