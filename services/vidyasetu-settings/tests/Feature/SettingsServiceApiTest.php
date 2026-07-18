<?php

namespace Tests\Feature;

use Tests\TestCase;

class SettingsServiceApiTest extends TestCase
{
    private const INTERNAL_KEY = 'test-internal-key';

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('settings.internal_service_key', self::INTERNAL_KEY);
        config()->set('settings.jwt_algorithm', 'RS256');
        config()->set('settings.jwt_public_key', 'storage/keys/jwt-public.pem');
        config()->set('cache.default', 'array');
        config()->set('settings.consul_register', false);
    }

    public function test_health_endpoint(): void
    {
        $this->getJson('/health')
            ->assertOk()
            ->assertJsonPath('service', 'settings-service');
    }

    public function test_settings_require_internal_key(): void
    {
        $this->getJson('/api/v1/settings')->assertStatus(403);
    }

    public function test_settings_require_jwt(): void
    {
        $this->withHeader('X-OEMS-Internal-Key', self::INTERNAL_KEY)
            ->getJson('/api/v1/settings')
            ->assertStatus(401);
    }

    public function test_system_update_requires_jwt(): void
    {
        $this->withHeader('X-OEMS-Internal-Key', self::INTERNAL_KEY)
            ->putJson('/api/v1/settings/system', ['app_name' => 'Test'])
            ->assertStatus(401);
    }
}
