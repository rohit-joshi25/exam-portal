<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\School;
use App\Models\SuperAdmin;
use App\Services\JwtService;
use Tests\TestCase;

class SchoolServiceApiTest extends TestCase
{
    private const INTERNAL_KEY = 'test-internal-key';

    private const JWT_SECRET = 'school-feature-test-secret';

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('school.internal_service_key', self::INTERNAL_KEY);
        config()->set('school.jwt_algorithm', 'HS256');
        config()->set('school.jwt_secret', self::JWT_SECRET);
        config()->set('school.jwt_issuer', 'oems-identity');
        config()->set('cache.default', 'array');
    }

    public function test_school_create_requires_internal_key(): void
    {
        $response = $this->postJson('/api/v1/schools', [
            'name' => 'Test',
            'code' => 'TEST-KEY-'.uniqid(),
        ]);

        $response->assertStatus(403);
    }

    public function test_school_create_requires_superadmin_jwt(): void
    {
        $response = $this->withHeader('X-OEMS-Internal-Key', self::INTERNAL_KEY)
            ->postJson('/api/v1/schools', [
                'name' => 'Test',
                'code' => 'TEST-JWT-'.uniqid(),
            ]);

        $response->assertStatus(401);
    }

    public function test_superadmin_can_create_and_update_school(): void
    {
        $superAdmin = SuperAdmin::query()->where('is_active', true)->first();
        if ($superAdmin === null) {
            $this->markTestSkipped('No active super admin in database.');
        }

        $code = 'TST-'.strtoupper(substr(uniqid(), -6));
        $token = $this->superAdminToken($superAdmin);

        $create = $this->withHeaders($this->apiHeaders($token))
            ->postJson('/api/v1/schools', [
                'name' => 'API Test School',
                'code' => $code,
                'city' => 'Test City',
                'status' => 'active',
            ]);

        $create->assertStatus(201)
            ->assertJsonPath('success', true);

        $schoolId = (int) $create->json('id');
        $this->assertGreaterThan(0, $schoolId);

        $update = $this->withHeaders($this->apiHeaders($token))
            ->putJson("/api/v1/schools/{$schoolId}", [
                'name' => 'API Test School Updated',
            ]);

        $update->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('school.name', 'API Test School Updated');

        School::query()->whereKey($schoolId)->delete();
    }

    public function test_admin_can_update_school_profile(): void
    {
        $school = School::query()->first();
        if ($school === null) {
            $this->markTestSkipped('No school in database.');
        }

        $admin = Admin::query()
            ->where('status', 'active')
            ->where('school_id', $school->id)
            ->first();

        if ($admin === null) {
            $this->markTestSkipped('No active admin for an existing school.');
        }

        $token = $this->adminToken($admin);

        $response = $this->withHeaders($this->apiHeaders($token))
            ->putJson('/api/v1/schools/me', [
                'name' => $school->name,
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('success', true);
    }

    public function test_superadmin_can_update_sidebar_permissions(): void
    {
        $superAdmin = SuperAdmin::query()->where('is_active', true)->first();
        $school = School::query()->first();

        if ($superAdmin === null || $school === null) {
            $this->markTestSkipped('Need super admin and at least one school.');
        }

        $token = $this->superAdminToken($superAdmin);
        $permissions = [
            'school_admin' => ['dashboard' => true, 'logs' => true],
        ];

        $response = $this->withHeaders($this->apiHeaders($token))
            ->putJson("/api/v1/schools/{$school->id}/settings/admin-sidebar-permissions", [
                'permissions' => $permissions,
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('success', true);
    }

    public function test_superadmin_can_list_schools_with_filters(): void
    {
        $superAdmin = SuperAdmin::query()->where('is_active', true)->first();
        if ($superAdmin === null) {
            $this->markTestSkipped('No active super admin in database.');
        }

        $token = $this->superAdminToken($superAdmin);

        $response = $this->withHeaders($this->apiHeaders($token))
            ->getJson('/api/v1/schools?per_page=5&exclude_status=draft');

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'data',
                'meta' => ['current_page', 'last_page', 'per_page', 'total'],
            ]);
    }

    public function test_superadmin_can_fetch_school_analytics(): void
    {
        $superAdmin = SuperAdmin::query()->where('is_active', true)->first();
        if ($superAdmin === null) {
            $this->markTestSkipped('No active super admin in database.');
        }

        $token = $this->superAdminToken($superAdmin);

        $response = $this->withHeaders($this->apiHeaders($token))
            ->getJson('/api/v1/schools/analytics');

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'stats' => ['total', 'active', 'inactive', 'draft'],
                'schools_by_board',
                'schools_by_type',
            ]);
    }

    /**
     * @return array<string, string>
     */
    private function apiHeaders(string $token): array
    {
        return [
            'X-OEMS-Internal-Key' => self::INTERNAL_KEY,
            'Authorization' => 'Bearer '.$token,
        ];
    }

    private function superAdminToken(SuperAdmin $superAdmin): string
    {
        return app(JwtService::class)->issue([
            'sub' => $superAdmin->id,
            'actor' => 'superadmin',
        ])['token'];
    }

    private function adminToken(Admin $admin): string
    {
        return app(JwtService::class)->issue([
            'sub' => $admin->id,
            'actor' => 'admin',
        ])['token'];
    }
}
