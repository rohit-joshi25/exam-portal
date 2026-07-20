<?php

namespace Tests\Feature;

use Tests\TestCase;

class ContractsServiceApiTest extends TestCase
{
    private const INTERNAL_KEY = 'test-internal-key';

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('contracts.internal_service_key', self::INTERNAL_KEY);
        config()->set('contracts.jwt_algorithm', 'RS256');
        config()->set('contracts.jwt_public_key', 'storage/keys/jwt-public.pem');
        config()->set('cache.default', 'array');
        config()->set('contracts.consul_register', false);
    }

    public function test_health_endpoint(): void
    {
        $this->getJson('/health')
            ->assertOk()
            ->assertJsonPath('service', 'contracts-service');
    }

    public function test_contracts_require_internal_key(): void
    {
        $this->getJson('/api/v1/contracts')->assertStatus(403);
    }

    public function test_contracts_require_jwt(): void
    {
        $this->withHeader('X-OEMS-Internal-Key', self::INTERNAL_KEY)
            ->getJson('/api/v1/contracts')
            ->assertStatus(401);
    }

    public function test_create_requires_jwt(): void
    {
        $this->withHeader('X-OEMS-Internal-Key', self::INTERNAL_KEY)
            ->postJson('/api/v1/contracts', [
                'school_id' => 1,
                'plan' => 'basic',
            ])
            ->assertStatus(401);
    }
}
