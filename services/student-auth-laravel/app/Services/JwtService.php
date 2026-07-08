<?php

namespace App\Services;

use Illuminate\Support\Str;
use UnexpectedValueException;

class JwtService
{
    public function __construct(
        private readonly JwtBlacklistService $blacklist,
    ) {}

    /**
     * @param  array<string, mixed>  $claims
     * @return array{token: string, expires_in: int, jti: string}
     */
    public function issue(array $claims): array
    {
        $expiresIn = (int) config('identity.jwt_expires_in', 3600);
        $now = time();
        $jti = (string) Str::uuid();

        $payload = array_merge($claims, [
            'jti' => $jti,
            'iss' => (string) config('identity.jwt_issuer', 'oems-identity'),
            'iat' => $now,
            'exp' => $now + $expiresIn,
        ]);

        return [
            'token' => $this->encode($payload),
            'expires_in' => $expiresIn,
            'jti' => $jti,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function decode(string $token, ?string $expectedActor = null): ?array
    {
        $secret = (string) config('identity.jwt_secret');
        if ($secret === '') {
            return null;
        }

        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            return null;
        }

        [$headerB64, $payloadB64, $signatureB64] = $parts;
        $signed = $headerB64.'.'.$payloadB64;
        $expected = $this->base64UrlEncode(hash_hmac('sha256', $signed, $secret, true));

        if (! hash_equals($expected, $signatureB64)) {
            return null;
        }

        try {
            $payloadJson = $this->base64UrlDecode($payloadB64);
            $payload = json_decode($payloadJson, true, 512, JSON_THROW_ON_ERROR);
        } catch (\Throwable) {
            return null;
        }

        if (! is_array($payload)) {
            return null;
        }

        $exp = $payload['exp'] ?? null;
        if (! is_int($exp) || $exp < time()) {
            return null;
        }

        $iss = $payload['iss'] ?? null;
        if ($iss !== (string) config('identity.jwt_issuer', 'oems-identity')) {
            return null;
        }

        $jti = (string) ($payload['jti'] ?? '');
        if ($jti !== '' && $this->blacklist->isRevoked($jti)) {
            return null;
        }

        if ($expectedActor !== null && ($payload['actor'] ?? null) !== $expectedActor) {
            return null;
        }

        return $payload;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function encode(array $payload): string
    {
        $secret = (string) config('identity.jwt_secret');
        if ($secret === '') {
            throw new UnexpectedValueException('JWT_SECRET is not configured.');
        }

        $header = $this->base64UrlEncode(json_encode(['typ' => 'JWT', 'alg' => 'HS256'], JSON_THROW_ON_ERROR));
        $body = $this->base64UrlEncode(json_encode($payload, JSON_THROW_ON_ERROR));
        $signature = $this->base64UrlEncode(hash_hmac('sha256', $header.'.'.$body, $secret, true));

        return $header.'.'.$body.'.'.$signature;
    }

    private function base64UrlEncode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }

    private function base64UrlDecode(string $value): string
    {
        $padding = strlen($value) % 4;
        if ($padding > 0) {
            $value .= str_repeat('=', 4 - $padding);
        }

        $decoded = base64_decode(strtr($value, '-_', '+/'), true);

        return $decoded === false ? '' : $decoded;
    }
}
