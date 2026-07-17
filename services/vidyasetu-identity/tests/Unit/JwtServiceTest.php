<?php

namespace Tests\Unit;

use App\Services\JwtBlacklistService;
use App\Services\JwtService;
use Tests\TestCase;

class JwtServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('identity.otp_cache_store', 'array');
        config()->set('identity.jwt_algorithm', 'HS256');
        config()->set('identity.jwt_secret', 'unit-test-secret');
        config()->set('identity.jwt_issuer', 'identity-tests');
        config()->set('identity.jwt_expires_in', 3600);
    }

    public function test_decode_rejects_tampered_token(): void
    {
        $service = app(JwtService::class);
        $issued = $service->issue([
            'sub' => 10,
            'actor' => 'student',
            'role' => 'student',
            'school_id' => 1,
        ]);

        $parts = explode('.', $issued['token']);
        $payload = json_decode(base64_decode(strtr($parts[1], '-_', '+/')), true);
        $payload['school_id'] = 9;
        $parts[1] = rtrim(strtr(base64_encode(json_encode($payload)), '+/', '-_'), '=');

        $tampered = implode('.', $parts);

        $this->assertNull($service->decode($tampered, 'student'));
    }

    public function test_decode_rejects_refresh_token_when_access_expected(): void
    {
        $service = app(JwtService::class);
        $refresh = $service->issueRefresh([
            'sub' => 22,
            'actor' => 'admin',
            'role' => 'school_admin',
            'school_id' => 2,
        ]);

        $this->assertNull($service->decode($refresh['token'], 'admin'));
        $this->assertNotNull($service->decode($refresh['token'], 'admin', 'refresh'));
    }

    public function test_decode_rejects_revoked_token(): void
    {
        $service = app(JwtService::class);
        $blacklist = app(JwtBlacklistService::class);
        $issued = $service->issue([
            'sub' => 10,
            'actor' => 'student',
            'role' => 'student',
            'school_id' => 1,
        ]);

        $payload = $service->decode($issued['token'], 'student');
        $this->assertNotNull($payload);
        $blacklist->revoke((string) $payload['jti'], (int) $payload['exp']);

        $this->assertNull($service->decode($issued['token'], 'student'));
    }

    public function test_public_jwks_empty_for_hs256(): void
    {
        $service = app(JwtService::class);

        $this->assertSame(['keys' => []], $service->publicJwks());
    }
}

