<?php

namespace Tests\Feature;

use Tests\TestCase;

class MediaServiceApiTest extends TestCase
{
    private const INTERNAL_KEY = 'test-internal-key';

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('media.internal_service_key', self::INTERNAL_KEY);
        config()->set('media.default_disk', 'local');
        config()->set('cache.default', 'array');
    }

    public function test_health_endpoint(): void
    {
        $this->getJson('/health')->assertOk()->assertJsonPath('service', 'media-service');
    }

    public function test_internal_data_url_requires_internal_key(): void
    {
        $this->postJson('/api/v1/internal/assets/from-data-url', [])
            ->assertStatus(403);

        $this->withHeader('X-OEMS-Internal-Key', self::INTERNAL_KEY)
            ->postJson('/api/v1/internal/assets/from-data-url', [
                'data_url' => 'not-a-valid-data-url',
                'school_id' => 1,
                'purpose' => 'violation_snapshot',
            ])
            ->assertStatus(422);
    }

    public function test_presign_upload_requires_jwt(): void
    {
        $this->withHeader('X-OEMS-Internal-Key', self::INTERNAL_KEY)
            ->postJson('/api/v1/assets/presign-upload', [])
            ->assertStatus(401);
    }
}
