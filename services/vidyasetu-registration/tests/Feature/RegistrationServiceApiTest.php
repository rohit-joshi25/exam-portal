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

    public function test_logging_middleware_platform_parity(): void
    {
        $src = file_get_contents(app_path('Http/Middleware/LogIdentityApiRequest.php'));
        $this->assertStringContainsString("Log::info('http.request'", $src);
        $this->assertStringContainsString("config('registration.log_requests'", $src);
        $this->assertStringContainsString("'service'", $src);
        $this->assertStringContainsString('razorpay_key_secret', $src);
        $this->assertStringNotContainsString('[exam]', $src);
    }

    public function test_dockerfile_ships_zz_logging(): void
    {
        $docker = file_get_contents(base_path('Dockerfile'));
        $this->assertStringContainsString('zz-logging.conf', $docker);
        $this->assertFileExists(base_path('docker/php/zz-logging.conf'));
    }

    public function test_payment_paid_bypass_route_removed(): void
    {
        $this->withHeader('X-OEMS-Internal-Key', self::INTERNAL_KEY)
            ->postJson('/api/v1/olympiad/demo-token/payment/paid', [
                'resume_token' => '00000000-0000-4000-8000-000000000001',
                'gateway' => 'razorpay',
            ])
            ->assertNotFound();
    }

    public function test_webhook_routes_use_gateway_signature_not_jwt(): void
    {
        $routes = file_get_contents(base_path('routes/api.php'));
        $this->assertStringContainsString("'/razorpay'", $routes);
        $this->assertStringContainsString('PaymentWebhookController', $routes);
        // Webhooks are registered before the internal.service group
        $webhookPos = strpos($routes, 'api/v1/webhooks');
        $internalPos = strpos($routes, "middleware('internal.service')");
        $this->assertNotFalse($webhookPos);
        $this->assertNotFalse($internalPos);
        $this->assertLessThan($internalPos, $webhookPos);

        $src = file_get_contents(app_path('Http/Controllers/Api/PaymentWebhookController.php'));
        $this->assertStringContainsString('hash_equals', $src);
        $this->assertStringContainsString('X-Razorpay-Signature', $src);
    }

    public function test_ensure_uses_identity_client_not_local_user_create(): void
    {
        $src = file_get_contents(app_path('Services/ExamRegistrationService.php'));
        $this->assertStringContainsString('IdentityClient', $src);
        $this->assertStringContainsString('ensureStudent', $src);
        $this->assertStringNotContainsString('User::create', $src);
        $this->assertStringNotContainsString('Str::random', $src);
        $this->assertFileExists(app_path('Services/IdentityClient.php'));
        $this->assertFileExists(app_path('Http/Controllers/Api/PaymentWebhookController.php'));
    }
}
