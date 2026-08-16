<?php

namespace App\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;
use Throwable;

/**
 * Encrypt on write; on read decrypt when possible, otherwise return raw
 * (legacy plaintext rows written before encryption was enabled).
 */
class EncryptedOrPlain implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): mixed
    {
        if ($value === null || $value === '') {
            return $value;
        }

        try {
            return Crypt::decryptString((string) $value);
        } catch (Throwable) {
            $raw = (string) $value;
            if ($this->looksLikeCiphertext($raw)) {
                return null;
            }

            return $value;
        }
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): mixed
    {
        if ($value === null || $value === '') {
            return $value;
        }

        return Crypt::encryptString((string) $value);
    }

    private function looksLikeCiphertext(string $value): bool
    {
        $candidates = [$value];
        $decoded = base64_decode($value, true);
        if (is_string($decoded) && $decoded !== '') {
            $candidates[] = $decoded;
        }

        foreach ($candidates as $candidate) {
            if (! str_starts_with(ltrim($candidate), '{')) {
                continue;
            }
            $json = json_decode($candidate, true);
            if (is_array($json) && isset($json['iv'], $json['value'], $json['mac'])) {
                return true;
            }
        }

        return false;
    }
}
