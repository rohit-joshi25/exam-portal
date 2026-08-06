<?php

namespace Tests\Feature;

use Tests\TestCase;

class RegistrationServiceApiTest extends TestCase
{
    private const INTERNAL_KEY = 'test-internal-key';

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('registration.internal_service_key', self::INTERNAL_KEY);
        config()->set('registration.jwt_algorithm', 'RS256');
        config()->set('registration.jwt_public_key', 'storage/keys/jwt-public.pem');
        config()->set('cache.default', 'array');
        config()->set('registration.consul_register', false);
    }

    public function test_health_endpoint(): void
    {
        $this->getJson('/health')
            ->assertOk()
            ->assertJsonPath('service', 'registration-service');
    }

    public function test_public_olympiad_requires_internal_key(): void
    {
        $this->getJson('/api/v1/olympiad/demo-token')->assertStatus(403);
    }

    public function test_admin_registrations_require_jwt(): void
    {
        $this->withHeader('X-OEMS-Internal-Key', self::INTERNAL_KEY)
            ->getJson('/api/v1/admin/exams/1/registrations')
            ->assertStatus(401);
    }

    public function test_payment_credentials_require_superadmin_jwt(): void
    {
        $this->withHeader('X-OEMS-Internal-Key', self::INTERNAL_KEY)
            ->getJson('/api/v1/superadmin/schools/1/payment-credentials')
            ->assertStatus(401);
    }
}
