<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use UnexpectedValueException;

class JwtService
{
    private mixed $cachedPrivateKey = null;

    private ?string $cachedPublicPem = null;

    public function __construct(
        private readonly JwtBlacklistService $blacklist,
    ) {}

    /**
     * @param  array<string, mixed>  $claims
     * @return array{token: string, expires_in: int, jti: string}
     */
    public function issue(array $claims): array
    {
        return $this->issueToken($claims, 'access', (int) config('identity.jwt_expires_in', 3600));
    }

    /**
     * @param  array<string, mixed>  $claims
     * @return array{token: string, expires_in: int, jti: string}
     */
    public function issueRefresh(array $claims): array
    {
        return $this->issueToken($claims, 'refresh', (int) config('identity.jwt_refresh_expires_in', 1209600));
    }

    /**
     * @param  array<string, mixed>  $claims
     * @return array{token: string, expires_in: int, jti: string}
     */
    private function issueToken(array $claims, string $tokenUse, int $expiresIn): array
    {
        $now = time();
        $jti = (string) Str::uuid();

        $payload = array_merge($claims, [
            'jti' => $jti,
            'token_use' => $tokenUse,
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
     * Publishable JWKS for RS256 (gateway / future Keycloak consumers).
     * Uses local JWT_PUBLIC_KEY only — never the external JWT_JWKS_URL.
     *
     * @return array{keys: list<array<string, mixed>>}
     */
    public function publicJwks(): array
    {
        $algorithm = strtoupper((string) config('identity.jwt_algorithm', 'HS256'));
        if ($algorithm !== 'RS256') {
            return ['keys' => []];
        }

        $public = trim((string) config('identity.jwt_public_key', ''));
        if ($public === '') {
            return ['keys' => []];
        }

        if (! str_contains($public, 'BEGIN')) {
            $public = $this->resolveKeyPath($public);
        }

        $publicPem = str_contains($public, 'BEGIN')
            ? $public
            : (@file_get_contents($public) ?: '');
        if ($publicPem === '') {
            return ['keys' => []];
        }

        $resource = openssl_pkey_get_public($publicPem);
        if ($resource === false) {
            return ['keys' => []];
        }

        $details = openssl_pkey_get_details($resource);
        if (! is_array($details) || ! isset($details['rsa']['n'], $details['rsa']['e'])) {
            return ['keys' => []];
        }

        $kid = (string) config('identity.jwt_kid', 'identity-key-1');

        return [
            'keys' => [[
                'kty' => 'RSA',
                'use' => 'sig',
                'alg' => 'RS256',
                'kid' => $kid !== '' ? $kid : 'identity-key-1',
                'n' => $this->base64UrlEncode($details['rsa']['n']),
                'e' => $this->base64UrlEncode($details['rsa']['e']),
            ]],
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function decode(string $token, ?string $expectedActor = null, ?string $expectedTokenUse = 'access'): ?array
    {
        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            return null;
        }

        [$headerB64, $payloadB64, $signatureB64] = $parts;
        $signed = $headerB64.'.'.$payloadB64;

        try {
            $headerJson = $this->base64UrlDecode($headerB64);
            $header = json_decode($headerJson, true, 512, JSON_THROW_ON_ERROR);
            $payloadJson = $this->base64UrlDecode($payloadB64);
            $payload = json_decode($payloadJson, true, 512, JSON_THROW_ON_ERROR);
        } catch (\Throwable) {
            return null;
        }

        if (! is_array($header) || ! is_array($payload)) {
            return null;
        }

        if (! $this->verifySignature($signed, $signatureB64, $header)) {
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

        if ($expectedTokenUse !== null && ($payload['token_use'] ?? 'access') !== $expectedTokenUse) {
            return null;
        }

        return $payload;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function encode(array $payload): string
    {
        $algorithm = strtoupper((string) config('identity.jwt_algorithm', 'HS256'));
        $headerPayload = ['typ' => 'JWT', 'alg' => $algorithm];
        $kid = (string) config('identity.jwt_kid', '');
        if ($kid !== '') {
            $headerPayload['kid'] = $kid;
        }
        $header = $this->base64UrlEncode(json_encode($headerPayload, JSON_THROW_ON_ERROR));
        $body = $this->base64UrlEncode(json_encode($payload, JSON_THROW_ON_ERROR));
        $signingInput = $header.'.'.$body;
        $signature = $this->sign($signingInput, $algorithm);

        return $header.'.'.$body.'.'.$signature;
    }

    private function sign(string $signingInput, string $algorithm): string
    {
        if ($algorithm === 'RS256') {
            $privateKey = $this->resolvePrivateKey();
            $signature = '';
            if (! openssl_sign($signingInput, $signature, $privateKey, OPENSSL_ALGO_SHA256)) {
                throw new UnexpectedValueException('Unable to sign JWT with RS256.');
            }

            return $this->base64UrlEncode($signature);
        }

        $secret = (string) config('identity.jwt_secret');
        if ($secret === '') {
            throw new UnexpectedValueException('JWT_SECRET is not configured.');
        }

        return $this->base64UrlEncode(hash_hmac('sha256', $signingInput, $secret, true));
    }

    /**
     * @param array<string,mixed> $header
     */
    private function verifySignature(string $signingInput, string $signatureB64, array $header): bool
    {
        $algorithm = strtoupper((string) ($header['alg'] ?? ''));
        $rawSignature = $this->base64UrlDecode($signatureB64);
        if ($rawSignature === '') {
            return false;
        }

        if ($algorithm === 'RS256') {
            $publicKey = $this->resolvePublicKey((string) ($header['kid'] ?? ''));
            if ($publicKey === null || $publicKey === '') {
                return false;
            }

            return openssl_verify($signingInput, $rawSignature, $publicKey, OPENSSL_ALGO_SHA256) === 1;
        }

        if ($algorithm === 'HS256') {
            $secret = (string) config('identity.jwt_secret');
            if ($secret === '') {
                return false;
            }
            $expected = hash_hmac('sha256', $signingInput, $secret, true);

            return hash_equals($expected, $rawSignature);
        }

        return false;
    }

    private function resolvePrivateKey(): mixed
    {
        if ($this->cachedPrivateKey !== null) {
            return $this->cachedPrivateKey;
        }

        $private = trim((string) config('identity.jwt_private_key', ''));
        if ($private === '') {
            throw new UnexpectedValueException('JWT_PRIVATE_KEY is not configured.');
        }

        $passphrase = (string) config('identity.jwt_private_key_passphrase', '');
        if (! str_contains($private, 'BEGIN')) {
            $path = $this->resolveKeyPath($private);
            $private = @file_get_contents($path) ?: '';
            if ($private === '') {
                throw new UnexpectedValueException('Unable to load JWT private key.');
            }
        }

        $resource = openssl_pkey_get_private($private, $passphrase);
        if ($resource === false) {
            throw new UnexpectedValueException('Unable to load JWT private key.');
        }

        $this->cachedPrivateKey = $resource;

        return $this->cachedPrivateKey;
    }

    private function resolvePublicKey(string $kid): ?string
    {
        $keyFromJwks = $this->resolvePublicKeyFromJwks($kid);
        if ($keyFromJwks !== null) {
            return $keyFromJwks;
        }

        if ($this->cachedPublicPem !== null) {
            return $this->cachedPublicPem;
        }

        $public = trim((string) config('identity.jwt_public_key', ''));
        if ($public === '') {
            return null;
        }

        if (str_contains($public, 'BEGIN')) {
            $this->cachedPublicPem = $public;

            return $this->cachedPublicPem;
        }

        $content = @file_get_contents($this->resolveKeyPath($public));
        if ($content === false || $content === '') {
            return null;
        }

        $this->cachedPublicPem = $content;

        return $this->cachedPublicPem;
    }

    private function resolveKeyPath(string $path): string
    {
        if ($path === '') {
            return $path;
        }

        if (
            str_starts_with($path, DIRECTORY_SEPARATOR)
            || preg_match('/^[A-Za-z]:[\\\\\\/]/', $path) === 1
        ) {
            return $path;
        }

        return base_path($path);
    }

    private function resolvePublicKeyFromJwks(string $kid): ?string
    {
        $url = trim((string) config('identity.jwt_jwks_url', ''));
        if ($url === '' || $kid === '') {
            return null;
        }

        $cacheKey = 'identity:jwks:'.md5($url);
        $ttl = max(30, (int) config('identity.jwt_jwks_cache_seconds', 300));
        $jwks = Cache::store((string) config('identity.otp_cache_store', 'redis'))
            ->remember($cacheKey, now()->addSeconds($ttl), function () use ($url) {
                return Http::timeout(3)->acceptJson()->get($url)->json();
            });

        if (! is_array($jwks) || ! isset($jwks['keys']) || ! is_array($jwks['keys'])) {
            return null;
        }

        foreach ($jwks['keys'] as $jwk) {
            if (! is_array($jwk) || ($jwk['kid'] ?? null) !== $kid) {
                continue;
            }
            if (($jwk['kty'] ?? null) !== 'RSA' || ($jwk['n'] ?? null) === null || ($jwk['e'] ?? null) === null) {
                continue;
            }

            return $this->jwkToPem((string) $jwk['n'], (string) $jwk['e']);
        }

        return null;
    }

    private function jwkToPem(string $n, string $e): string
    {
        $modulus = $this->base64UrlDecode($n);
        $exponent = $this->base64UrlDecode($e);

        $modulus = ltrim($modulus, "\x00");
        if ((ord($modulus[0]) ?? 0) > 0x7f) {
            $modulus = "\x00".$modulus;
        }

        $components = $this->derEncodeInteger($modulus).$this->derEncodeInteger($exponent);
        $rsaPublicKey = $this->derEncodeSequence($components);
        $algoIdentifier = hex2bin('300d06092a864886f70d0101010500');
        $bitString = "\x03".$this->derEncodeLength(strlen($rsaPublicKey) + 1)."\x00".$rsaPublicKey;
        $spki = $this->derEncodeSequence($algoIdentifier.$bitString);

        return "-----BEGIN PUBLIC KEY-----\n"
            .chunk_split(base64_encode($spki), 64, "\n")
            ."-----END PUBLIC KEY-----\n";
    }

    private function derEncodeInteger(string $value): string
    {
        return "\x02".$this->derEncodeLength(strlen($value)).$value;
    }

    private function derEncodeSequence(string $value): string
    {
        return "\x30".$this->derEncodeLength(strlen($value)).$value;
    }

    private function derEncodeLength(int $length): string
    {
        if ($length < 0x80) {
            return chr($length);
        }

        $temp = ltrim(pack('N', $length), "\x00");

        return chr(0x80 | strlen($temp)).$temp;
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
