<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class NotificationServiceApiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config([
            'notification.internal_service_key' => 'test-internal-key',
            'notification.mail_enabled' => true,
            'notification.sms_enabled' => false,
            'mail.default' => 'array',
        ]);
    }

    public function test_health_ok(): void
    {
        $this->getJson('/health')
            ->assertOk()
            ->assertJsonPath('service', 'notification-service');
    }

    public function test_events_require_internal_key(): void
    {
        $this->postJson('/api/v1/events', ['event' => 'registration.paid'])
            ->assertForbidden();
    }

    public function test_registration_paid_event_accepts(): void
    {
        Mail::fake();

        $this->withHeaders(['X-OEMS-Internal-Key' => 'test-internal-key'])
            ->postJson('/api/v1/events', [
                'event' => 'registration.paid',
                'registration_id' => 9,
                'exam_id' => 3,
                'name' => 'Ada',
                'email' => 'ada@example.com',
                'is_new_account' => false,
            ])
            ->assertStatus(202)
            ->assertJsonPath('success', true)
            ->assertJsonPath('handled', true);

        Mail::assertSent(\App\Mail\RegistrationPaidMail::class);
    }

    public function test_inbound_email_accepts(): void
    {
        Mail::fake();

        $this->withHeaders(['X-OEMS-Internal-Key' => 'test-internal-key'])
            ->postJson('/api/v1/notifications/email', [
                'to' => 'ops@example.com',
                'subject' => 'Hello',
                'body' => 'World',
            ])
            ->assertStatus(202)
            ->assertJsonPath('success', true);

        Mail::assertSent(\App\Mail\GenericTextMail::class);
    }
}
