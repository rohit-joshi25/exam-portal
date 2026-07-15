<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\SuperAdmin;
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

    public function test_admin_can_create_exam_draft(): void
    {
        $admin = Admin::query()->where('status', 'active')->first();
        if ($admin === null) {
            $this->markTestSkipped('No active admin in database.');
        }

        $token = $this->adminToken($admin);
        $code = strtoupper(substr(uniqid(), -4));

        $response = $this->withHeaders($this->apiHeaders($token))
            ->postJson('/api/v1/exams', [
                'title' => 'API Draft Exam '.$code,
                'class' => '10',
                'subject' => 'Math',
                'academic_session' => '2025–26',
                'exam_type' => 'final',
                'exam_mode' => 'school',
                'duration_minutes' => 60,
                'pass_marks' => 20,
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('success', true);

        $examId = (int) $response->json('id');
        Exam::query()->whereKey($examId)->delete();
    }

    public function test_student_save_answers_requires_auth(): void
    {
        $exam = Exam::query()->first();
        if ($exam === null) {
            $this->markTestSkipped('No exam in database.');
        }

        $response = $this->withHeader('X-OEMS-Internal-Key', self::INTERNAL_KEY)
            ->postJson('/api/v1/student/exams/'.$exam->id.'/answers', [
                'session_token' => 'test',
                'answers' => [],
            ]);

        $response->assertStatus(401);
    }

    public function test_student_can_save_draft_answers_during_attempt(): void
    {
        $attempt = ExamAttempt::query()
            ->where('status', 'in_progress')
            ->whereNull('submitted_at')
            ->whereNotNull('session_token')
            ->with(['user', 'exam'])
            ->first();

        if ($attempt === null || $attempt->user === null || $attempt->exam === null) {
            $this->markTestSkipped('No in-progress attempt in database.');
        }

        if ($attempt->exam->exam_type === 'mock') {
            $this->markTestSkipped('No non-mock in-progress attempt in database.');
        }

        $token = $this->studentToken($attempt->user);

        $response = $this->withHeaders($this->apiHeaders($token))
            ->postJson('/api/v1/student/exams/'.$attempt->exam_id.'/answers', [
                'session_token' => $attempt->session_token,
                'answers' => ['999999' => 'A'],
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('success', true);
    }

    public function test_superadmin_can_list_exams(): void
    {
        $superAdmin = SuperAdmin::query()->where('is_active', true)->first();
        if ($superAdmin === null) {
            $this->markTestSkipped('No active super admin in database.');
        }

        $token = $this->superAdminToken($superAdmin);

        $response = $this->withHeaders($this->apiHeaders($token))
            ->getJson('/api/v1/superadmin/exams?per_page=5');

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'data',
                'meta' => ['current_page', 'last_page', 'per_page', 'total'],
            ]);
    }

    public function test_admin_force_submit_rejects_completed_attempt(): void
    {
        $admin = Admin::query()->where('status', 'active')->first();
        $attempt = ExamAttempt::query()
            ->where('status', '!=', 'in_progress')
            ->where('school_id', $admin?->school_id)
            ->first();

        if ($admin === null || $attempt === null) {
            $this->markTestSkipped('No active admin or completed attempt for admin school.');
        }

        $token = $this->adminToken($admin);

        $response = $this->withHeaders($this->apiHeaders($token))
            ->postJson('/api/v1/attempts/'.$attempt->id.'/force-submit', [
                'reason' => 'Feature test force submit',
            ]);

        $response->assertStatus(400)
            ->assertJsonPath('success', false);
    }

    public function test_mock_exam_list_is_filtered_by_student_class(): void
    {
        $student = User::query()
            ->where('role', 'student')
            ->where('status', 'active')
            ->whereNotNull('grade')
            ->first();

        if ($student === null) {
            $this->markTestSkipped('No active student with grade in database.');
        }

        $token = $this->studentToken($student);

        $response = $this->withHeaders($this->apiHeaders($token))
            ->getJson('/api/v1/student/exams/mock?per_page=50');

        $response->assertStatus(200)
            ->assertJsonPath('success', true);

        foreach ($response->json('data') as $exam) {
            $this->assertSame($student->grade, $exam['class'] ?? null);
        }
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

    private function superAdminToken(SuperAdmin $superAdmin): string
    {
        return app(JwtService::class)->issue([
            'sub' => $superAdmin->id,
            'actor' => 'superadmin',
            'role' => $superAdmin->role,
        ])['token'];
    }
}
