<?php

namespace Tests\Unit;

use App\Services\CloudFrontUrlService;
use App\Services\MediaPathService;
use App\Services\MediaStorageService;
use App\Services\VirusScanHookService;
use Tests\TestCase;

class MediaStorageLimitsTest extends TestCase
{
    private function storage(): MediaStorageService
    {
        return new MediaStorageService(
            new MediaPathService,
            new CloudFrontUrlService,
            new VirusScanHookService,
        );
    }

    public function test_violation_snapshot_size_limit(): void
    {
        $this->assertSame(1_500_000, $this->storage()->maxBytesFor('image/jpeg', 'violation_snapshot'));
    }

    public function test_elearning_pdf_size_limit(): void
    {
        $this->assertSame(20_971_520, $this->storage()->maxBytesFor('application/pdf', 'elearning_pdf'));
    }

    public function test_mime_prefix_fallback_when_purpose_unknown(): void
    {
        $this->assertSame(5_242_880, $this->storage()->maxBytesFor('image/png', 'custom_purpose'));
    }

    public function test_octet_stream_not_in_allowlist(): void
    {
        $allowed = config('media.allowed_mimes', []);
        $this->assertNotContains('application/octet-stream', $allowed);
    }
}
