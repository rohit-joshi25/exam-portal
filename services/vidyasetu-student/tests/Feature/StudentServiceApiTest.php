<?php

namespace Tests\Feature;

use Tests\TestCase;

class StudentServiceApiTest extends TestCase
{
    private const INTERNAL_KEY = 'test-internal-key';

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('student.internal_service_key', self::INTERNAL_KEY);
        config()->set('student.jwt_algorithm', 'RS256');
        config()->set('student.jwt_public_key', 'storage/keys/jwt-public.pem');
        config()->set('cache.default', 'array');
        config()->set('student.consul_register', false);
    }

    public function test_health_endpoint(): void
    {
        $this->getJson('/health')
            ->assertOk()
            ->assertJsonPath('service', 'student-service');
    }

    public function test_dashboard_requires_internal_key(): void
    {
        $this->getJson('/api/v1/student/dashboard')->assertStatus(403);
    }

    public function test_dashboard_requires_jwt(): void
    {
        $this->withHeader('X-OEMS-Internal-Key', self::INTERNAL_KEY)
            ->getJson('/api/v1/student/dashboard')
            ->assertStatus(401);
    }

    public function test_notifications_require_jwt(): void
    {
        $this->withHeader('X-OEMS-Internal-Key', self::INTERNAL_KEY)
            ->getJson('/api/v1/student/notifications')
            ->assertStatus(401);
    }
}
