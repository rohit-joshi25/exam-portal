<?php

namespace Tests\Feature;

use Tests\TestCase;

class AdminServiceApiTest extends TestCase
{
    private const INTERNAL_KEY = 'test-internal-key';

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('admin.internal_service_key', self::INTERNAL_KEY);
        config()->set('admin.jwt_algorithm', 'RS256');
        config()->set('admin.jwt_public_key', 'storage/keys/jwt-public.pem');
        config()->set('cache.default', 'array');
        config()->set('admin.consul_register', false);
    }

    public function test_health_endpoint(): void
    {
        $this->getJson('/health')
            ->assertOk()
            ->assertJsonPath('service', 'admin-service');
    }

    public function test_admins_require_internal_key(): void
    {
        $this->getJson('/api/v1/admins')->assertStatus(403);
    }

    public function test_admins_require_jwt(): void
    {
        $this->withHeader('X-OEMS-Internal-Key', self::INTERNAL_KEY)
            ->getJson('/api/v1/admins')
            ->assertStatus(401);
    }

    public function test_staff_require_jwt(): void
    {
        $this->withHeader('X-OEMS-Internal-Key', self::INTERNAL_KEY)
            ->getJson('/api/v1/staff')
            ->assertStatus(401);
    }
}
