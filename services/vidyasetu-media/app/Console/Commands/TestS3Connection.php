<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Throwable;

class TestS3Connection extends Command
{
    protected $signature = 's3:test';

    protected $description = 'Test media-service S3 access (public + private disks: list, upload, download, delete)';

    public function handle(): int
    {
        $bucket = config('filesystems.disks.s3.bucket');
        $region = config('filesystems.disks.s3.region');
        $key = config('filesystems.disks.s3.key');

        if ($key === null || $key === '') {
            $this->error('AWS_ACCESS_KEY_ID is missing in .env');
            $this->line('Add credentials from DevOps, then run: php artisan config:clear && php artisan s3:test');

            return self::FAILURE;
        }

        $publicDisk = (string) config('media.public_disk', 's3');
        $privateDisk = (string) config('media.private_disk', 's3');

        $this->info("Bucket: {$bucket} ({$region})");
        $this->line("Public disk: {$publicDisk} | Private disk: {$privateDisk}");

        $stamp = now()->format('YmdHis');
        $publicPath = "media-service/s3-test/{$stamp}_public.txt";
        $privatePath = "media-service/s3-test/{$stamp}_private.txt";
        $content = 'vidyasetu-media S3 connectivity test at '.now()->toIso8601String();

        try {
            $this->line('1/5 Listing s3 disk root...');
            $files = Storage::disk('s3')->files('');
            $this->line('   OK — '.count($files).' file(s) at root');

            $this->line("2/5 Uploading via public disk ({$publicDisk})...");
            if (! Storage::disk($publicDisk)->put($publicPath, $content)) {
                $this->error('   Public upload failed — check AWS credentials and bucket permissions');

                return self::FAILURE;
            }
            $this->line('   OK');

            $this->line('3/5 Downloading public probe...');
            $downloaded = Storage::disk($publicDisk)->get($publicPath);
            if ($downloaded !== $content) {
                $this->error('   Downloaded content does not match upload');

                return self::FAILURE;
            }
            $this->line('   OK');

            $this->line("4/5 Uploading private snapshot probe ({$privateDisk})...");
            if (! Storage::disk($privateDisk)->put($privatePath, 'private snapshot probe')) {
                $this->error('   Private upload failed');

                return self::FAILURE;
            }
            $this->line('   OK');

            $this->line('5/5 Cleaning probes...');
            Storage::disk($publicDisk)->delete($publicPath);
            Storage::disk($privateDisk)->delete($privatePath);
            $this->line('   OK');

            $this->newLine();
            $this->info('S3 test passed — public and private media disks.');

            return self::SUCCESS;
        } catch (Throwable $e) {
            $this->error('S3 test failed: '.$e->getMessage());

            return self::FAILURE;
        }
    }
}
