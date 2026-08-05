<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureAdminRole;
use App\Models\Admin;
use Illuminate\Http\Request;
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
        config()->set('admin.log_requests', false);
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

    public function test_staff_require_internal_key(): void
    {
        $this->getJson('/api/v1/staff')->assertStatus(403);
    }

    public function test_ensure_admin_role_rejects_non_school_admin(): void
    {
        $middleware = new EnsureAdminRole;
        $request = Request::create('/api/v1/staff', 'GET');
        $request->attributes->set('auth_user', new Admin([
            'role' => Admin::ROLE_STAFF,
            'status' => 'active',
        ]));

        $response = $middleware->handle($request, fn () => response('ok'), 'school_admin');

        $this->assertSame(403, $response->getStatusCode());
    }

    public function test_ensure_admin_role_allows_school_admin(): void
    {
        $middleware = new EnsureAdminRole;
        $request = Request::create('/api/v1/staff', 'GET');
        $request->attributes->set('auth_user', new Admin([
            'role' => Admin::ROLE_SCHOOL_ADMIN,
            'status' => 'active',
        ]));

        $response = $middleware->handle($request, fn () => response('ok'), 'school_admin');

        $this->assertSame(200, $response->getStatusCode());
    }
}
