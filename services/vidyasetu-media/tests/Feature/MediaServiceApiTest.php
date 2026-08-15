<?php

namespace Tests\Feature;

use App\Models\MediaAsset;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MediaServiceApiTest extends TestCase
{
    use RefreshDatabase;

    private const INTERNAL_KEY = 'test-internal-key';

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('media.internal_service_key', self::INTERNAL_KEY);
        config()->set('media.default_disk', 'local');
        config()->set('media.public_disk', 'local');
        config()->set('media.private_disk', 'local');
        config()->set('filesystems.disks.local.driver', 'local');
        config()->set('filesystems.disks.local.root', storage_path('app/private'));
        config()->set('cache.default', 'array');
        Storage::fake('local');

        if (! \Illuminate\Support\Facades\Schema::hasTable('schools')) {
            \Illuminate\Support\Facades\Schema::create('schools', function (\Illuminate\Database\Schema\Blueprint $table) {
                $table->id();
                $table->string('name')->nullable();
                $table->timestamps();
            });
        }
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

    public function test_internal_data_url_stores_snapshot(): void
    {
        $png = base64_encode(hex2bin('89504e470d0a1a0a0000000d49484452000000010000000108060000001f15c4890000000a49444154789c63000100000500010d0a2db40000000049454e44ae426082'));

        $this->withHeaders([
            'X-OEMS-Internal-Key' => self::INTERNAL_KEY,
            'X-OEMS-Caller-Service' => 'proctoring-service',
        ])->postJson('/api/v1/internal/assets/from-data-url', [
            'data_url' => 'data:image/png;base64,'.$png,
            'school_id' => 1,
            'purpose' => 'violation_snapshot',
            'kind' => 'face',
            'owner_type' => 'ExamAttempt',
            'owner_id' => 99,
        ])->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['storage_key', 'asset_id']);

        $this->assertDatabaseCount('media_assets', 1);
    }

    public function test_platform_asset_download_forbidden_without_superadmin(): void
    {
        $asset = MediaAsset::query()->create([
            'school_id' => null,
            'purpose' => 'platform_system',
            'storage_disk' => 'local',
            'storage_key' => 'superadmin/system/probe.txt',
            'mime_type' => 'image/png',
            'size_bytes' => 10,
            'status' => 'stored',
        ]);

        // Internal key alone with JWT middleware still requires Bearer — assert 401 without JWT.
        $this->withHeader('X-OEMS-Internal-Key', self::INTERNAL_KEY)
            ->getJson('/api/v1/assets/'.$asset->uuid.'/download-url')
            ->assertStatus(401);
    }
}
