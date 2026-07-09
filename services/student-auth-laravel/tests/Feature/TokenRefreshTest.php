<?php

namespace Tests\Feature;

use Tests\TestCase;

class TokenRefreshTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('identity.internal_service_key', 'test-internal-key');
        config()->set('identity.jwt_algorithm', 'HS256');
        config()->set('identity.jwt_secret', 'feature-secret');
        config()->set('identity.otp_cache_store', 'array');
    }

    public function test_refresh_requires_internal_key(): void
    {
        $response = $this->postJson('/api/v1/token/refresh', [
            'refresh_token' => 'dummy',
        ]);

        $response->assertStatus(403);
    }

    public function test_refresh_rejects_invalid_refresh_token(): void
    {
        $response = $this->withHeader('X-OEMS-Internal-Key', 'test-internal-key')
            ->postJson('/api/v1/token/refresh', [
                'refresh_token' => 'invalid.refresh.token',
            ]);

        $response->assertStatus(401)
            ->assertJson([
                'success' => false,
                'message' => 'Invalid refresh token.',
            ]);
    }
}

