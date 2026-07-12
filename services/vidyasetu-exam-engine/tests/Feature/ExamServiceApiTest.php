<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\User;
use App\Services\JwtService;
use Tests\TestCase;

class ExamServiceApiTest extends TestCase
{
    private const INTERNAL_KEY = 'test-internal-key';

    private const JWT_SECRET = 'exam-feature-test-secret';

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('exam.internal_service_key', self::INTERNAL_KEY);
        config()->set('exam.jwt_algorithm', 'HS256');
        config()->set('exam.jwt_secret', self::JWT_SECRET);
        config()->set('exam.jwt_issuer', 'oems-identity');
        config()->set('cache.default', 'array');
    }

    public function test_exam_list_requires_internal_key(): void
    {
        $response = $this->getJson('/api/v1/exams');

        $response->assertStatus(403);
    }

    public function test_exam_list_requires_admin_jwt(): void
    {
        $response = $this->withHeader('X-OEMS-Internal-Key', self::INTERNAL_KEY)
            ->getJson('/api/v1/exams');

        $response->assertStatus(401);
    }

    public function test_admin_can_list_exams(): void
    {
        $admin = Admin::query()->where('status', 'active')->first();
        if ($admin === null) {
            $this->markTestSkipped('No active admin in database.');
        }

        $token = $this->adminToken($admin);

        $response = $this->withHeaders($this->apiHeaders($token))
            ->getJson('/api/v1/exams?per_page=5');

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'data',
                'meta' => ['current_page', 'last_page', 'per_page', 'total'],
            ]);
    }

    public function test_student_can_list_exams_and_mock_exams(): void
    {
        $student = User::query()
            ->where('role', 'student')
            ->where('status', 'active')
            ->first();

        if ($student === null) {
            $this->markTestSkipped('No active student in database.');
        }

        $token = $this->studentToken($student);

        $list = $this->withHeaders($this->apiHeaders($token))
            ->getJson('/api/v1/student/exams?per_page=5');

        $list->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'data',
                'meta' => ['current_page', 'last_page', 'per_page', 'total', 'attempted_exam_ids'],
            ]);

        $mock = $this->withHeaders($this->apiHeaders($token))
            ->getJson('/api/v1/student/exams/mock?per_page=5');

        $mock->assertStatus(200)
            ->assertJsonPath('success', true);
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

    private function adminToken(Admin $admin): string
    {
        return app(JwtService::class)->issue([
            'sub' => $admin->id,
            'actor' => 'admin',
            'school_id' => $admin->school_id,
        ])['token'];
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
