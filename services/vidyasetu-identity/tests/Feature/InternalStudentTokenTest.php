<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class InternalStudentTokenTest extends TestCase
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

    public function test_issue_token_requires_internal_key(): void
    {
        $response = $this->postJson('/api/v1/internal/students/token', [
            'user_id' => 1,
        ]);

        $response->assertStatus(403);
    }

    public function test_issue_token_returns_jwts_for_active_student(): void
    {
        $student = User::query()
            ->where('role', 'student')
            ->where('status', 'active')
            ->first();

        if ($student === null) {
            $this->markTestSkipped('Need an active student in the database.');
        }

        $response = $this->withHeader('X-OEMS-Internal-Key', self::INTERNAL_KEY)
            ->postJson('/api/v1/internal/students/token', [
                'user_id' => (int) $student->id,
            ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('user.id', (int) $student->id);

        $this->assertNotEmpty($response->json('token'));
        $this->assertNotEmpty($response->json('refresh_token'));
    }
}
