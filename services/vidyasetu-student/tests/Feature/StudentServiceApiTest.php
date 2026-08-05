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
        config()->set('student.jwt_jwks_url', '');
        config()->set('cache.default', 'array');
        config()->set('student.consul_register', false);
        config()->set('student.log_requests', false);
        config()->set('student.media_service_enabled', false);
        config()->set('student.legacy_aggregates', true);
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

    public function test_legacy_aggregates_middleware_returns_501_when_disabled(): void
    {
        config()->set('student.legacy_aggregates', false);

        $middleware = new \App\Http\Middleware\EnsureLegacyAggregatesEnabled;
        $request = \Illuminate\Http\Request::create('/api/v1/student/dashboard', 'GET');
        $response = $middleware->handle($request, fn () => response()->json(['ok' => true]));
        $this->assertSame(501, $response->getStatusCode());
    }

    public function test_elearning_query_scopes_school_id(): void
    {
        $src = file_get_contents(app_path('Http/Controllers/Api/ElearningController.php'));
        $this->assertStringContainsString("where('school_id', \$schoolId)", $src);
        $this->assertStringContainsString("where('school_id', (int) \$student->school_id)", $src);
    }

    public function test_admin_student_has_import_and_password_reset(): void
    {
        $src = file_get_contents(app_path('Http/Controllers/Api/AdminStudentController.php'));
        $this->assertStringContainsString("->where('school_id', \$admin->school_id)", $src);
        $this->assertStringContainsString('bulkImport', $src);
        $this->assertStringContainsString('resetPassword', $src);
        $this->assertStringContainsString('IdentityClient', $src);
    }

    public function test_superadmin_does_not_terminate_attempts(): void
    {
        $src = file_get_contents(app_path('Http/Controllers/Api/SuperAdminStudentController.php'));
        $this->assertStringNotContainsString('ExamAttempt', $src);
        $this->assertStringContainsString('exam-engine', $src);
    }

    public function test_logging_middleware_platform_parity(): void
    {
        $src = file_get_contents(app_path('Http/Middleware/LogIdentityApiRequest.php'));
        $this->assertStringContainsString("Log::info('http.request'", $src);
        $this->assertStringContainsString("config('student.log_requests'", $src);
        $this->assertStringContainsString("'service'", $src);
        $this->assertStringNotContainsString('[exam]', $src);
    }

    public function test_dockerfile_ships_zz_logging(): void
    {
        $docker = file_get_contents(base_path('Dockerfile'));
        $this->assertStringContainsString('zz-logging.conf', $docker);
        $this->assertFileExists(base_path('docker/php/zz-logging.conf'));
    }
}
