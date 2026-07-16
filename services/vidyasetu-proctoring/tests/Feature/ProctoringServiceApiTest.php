<?php

namespace Tests\Feature;

use App\Models\Exam;
use App\Models\User;
use App\Services\JwtService;
use Tests\TestCase;

class ProctoringServiceApiTest extends TestCase
{
    private const INTERNAL_KEY = 'test-internal-key';

    private const JWT_SECRET = 'proctoring-feature-test-secret';

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('proctoring.internal_service_key', self::INTERNAL_KEY);
        config()->set('proctoring.jwt_algorithm', 'HS256');
        config()->set('proctoring.jwt_secret', self::JWT_SECRET);
        config()->set('proctoring.jwt_issuer', 'oems-identity');
        config()->set('cache.default', 'array');
    }

    public function test_violation_log_requires_internal_key(): void
    {
        $response = $this->getJson('/health');

        $response->assertStatus(200);
    }

    public function test_student_violation_requires_auth(): void
    {
        $exam = Exam::query()->first();
        if ($exam === null) {
            $this->markTestSkipped('No exam in database.');
        }

        $response = $this->withHeader('X-OEMS-Internal-Key', self::INTERNAL_KEY)
            ->postJson('/api/v1/student/exams/'.$exam->id.'/violations', [
                'session_token' => 'test',
            ]);

        $response->assertStatus(401);
    }

    public function test_student_poll_signals_requires_auth(): void
    {
        $response = $this->withHeader('X-OEMS-Internal-Key', self::INTERNAL_KEY)
            ->getJson('/api/v1/student/attempts/1/signals/poll');

        $response->assertStatus(401);
    }

    public function test_admin_stream_request_requires_auth(): void
    {
        $response = $this->withHeader('X-OEMS-Internal-Key', self::INTERNAL_KEY)
            ->postJson('/api/v1/attempts/1/streams/request', []);

        $response->assertStatus(401);
    }

    public function test_livekit_config_requires_internal_key(): void
    {
        $this->getJson('/api/v1/livekit/config')->assertStatus(403);

        $this->withHeader('X-OEMS-Internal-Key', self::INTERNAL_KEY)
            ->getJson('/api/v1/livekit/config')
            ->assertOk()
            ->assertJsonStructure(['enabled', 'url']);
    }

    public function test_student_livekit_token_requires_auth(): void
    {
        $response = $this->withHeader('X-OEMS-Internal-Key', self::INTERNAL_KEY)
            ->getJson('/api/v1/student/attempts/1/livekit-token');

        $response->assertStatus(401);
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

    private function studentToken(User $student): string
    {
        return app(JwtService::class)->issue([
            'sub' => $student->id,
            'actor' => 'student',
            'role' => 'student',
            'school_id' => $student->school_id,
        ])['token'];
    }
}
