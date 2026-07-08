<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Throwable;

class TestS3Connection extends Command
{
    protected $signature = 's3:test';

    protected $description = 'Test S3 bucket access (list, upload, download, delete)';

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

        $this->info("Bucket: {$bucket} ({$region})");

        $testFile = 'test.txt';
        $content = 'OEMS S3 connectivity test at '.now()->toIso8601String();

        try {
            $this->line('1/4 Listing bucket root...');
            $files = Storage::disk('s3')->files('');
            $this->line('   OK — '.count($files).' file(s) at root');

            $this->line('2/4 Uploading test.txt...');
            if (! Storage::disk('s3')->put($testFile, $content)) {
                $this->error('   Upload failed — check AWS credentials and bucket permissions');

                return self::FAILURE;
            }
            $this->line('   OK');

            $this->line('3/4 Downloading test.txt...');
            $downloaded = Storage::disk('s3')->get($testFile);
            if ($downloaded !== $content) {
                $this->error('   Downloaded content does not match upload');

                return self::FAILURE;
            }
            $this->line('   OK');

            $this->line('4/4 Deleting test.txt...');
            Storage::disk('s3')->delete($testFile);
            $this->line('   OK');

            $this->line('5/5 Testing private snapshot path (exam violations)...');
            $privatePath = admin_storage_path(1, 'violation-snapshots/test/'.now()->format('YmdHis').'_probe.txt');
            if (! Storage::disk('local')->put($privatePath, 'private snapshot probe')) {
                $this->error('   Private upload failed');

                return self::FAILURE;
            }
            Storage::disk('local')->delete($privatePath);
            $this->line('   OK');

            $this->newLine();
            $this->info('S3 test passed — public uploads and private exam snapshots.');

            return self::SUCCESS;
        } catch (Throwable $e) {
            $this->error('S3 test failed: '.$e->getMessage());

            return self::FAILURE;
        }
    }
}
