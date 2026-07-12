<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\SuperAdmin;
use App\Services\JwtService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SuperAdminProvisionTest extends TestCase
{
    private const INTERNAL_KEY = 'test-internal-key';

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('identity.internal_service_key', self::INTERNAL_KEY);
        config()->set('identity.jwt_algorithm', 'HS256');
        config()->set('identity.jwt_secret', 'identity-feature-test-secret');
        config()->set('identity.jwt_issuer', 'oems-identity');
        config()->set('identity.otp_cache_store', 'array');
    }

    public function test_create_admin_requires_internal_key(): void
    {
        $response = $this->postJson('/api/v1/superadmin/admins', [
            'name' => 'Test',
            'email' => 'test@example.com',
            'password' => 'password123',
            'role' => 'school_admin',
            'status' => 'active',
        ]);

        $response->assertStatus(403);
    }

    public function test_superadmin_can_create_admin(): void
    {
        $superAdmin = SuperAdmin::query()->where('is_active', true)->first();
        $schoolId = DB::table('schools')->value('id');

        if ($superAdmin === null || $schoolId === null) {
            $this->markTestSkipped('Need active super admin and school in database.');
        }

        $email = 'api-admin-'.uniqid().'@test.local';
        $token = app(JwtService::class)->issue([
            'sub' => $superAdmin->id,
            'actor' => 'superadmin',
        ])['token'];

        $response = $this->withHeader('X-OEMS-Internal-Key', self::INTERNAL_KEY)
            ->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/superadmin/admins', [
                'name' => 'API Provisioned Admin',
                'email' => $email,
                'password' => 'SecurePass123',
                'role' => 'school_admin',
                'school_id' => (int) $schoolId,
                'status' => 'active',
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('success', true);

        $adminId = (int) $response->json('id');
        $admin = Admin::query()->find($adminId);
        $this->assertNotNull($admin);
        $this->assertTrue(Hash::check('SecurePass123', $admin->password));

        Admin::query()->whereKey($adminId)->delete();
    }

    public function test_superadmin_can_reset_admin_password(): void
    {
        $superAdmin = SuperAdmin::query()->where('is_active', true)->first();
        $schoolId = DB::table('schools')->value('id');

        if ($superAdmin === null || $schoolId === null) {
            $this->markTestSkipped('Need active super admin and school in database.');
        }

        $email = 'api-reset-'.uniqid().'@test.local';
        $admin = Admin::query()->create([
            'school_id' => (int) $schoolId,
            'name' => 'Reset Target',
            'email' => $email,
            'password' => Hash::make('OldPass12345'),
            'role' => 'school_admin',
            'status' => 'active',
        ]);

        $token = app(JwtService::class)->issue([
            'sub' => $superAdmin->id,
            'actor' => 'superadmin',
        ])['token'];

        $response = $this->withHeader('X-OEMS-Internal-Key', self::INTERNAL_KEY)
            ->withHeader('Authorization', 'Bearer '.$token)
            ->postJson("/api/v1/superadmin/admins/{$admin->id}/password/reset", [
                'password' => 'NewPass12345',
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('success', true);

        $admin->refresh();
        $this->assertTrue(Hash::check('NewPass12345', $admin->password));

        $admin->delete();
    }
}
