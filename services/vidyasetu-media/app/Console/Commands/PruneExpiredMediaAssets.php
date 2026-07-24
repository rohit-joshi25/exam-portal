<?php

namespace App\Console\Commands;

use App\Services\MediaStorageService;
use Illuminate\Console\Command;

class PruneExpiredMediaAssets extends Command
{
    protected $signature = 'media:prune-expired {--limit=200 : Max assets to prune per run}';

    protected $description = 'Delete expired media assets and their storage objects';

    public function handle(MediaStorageService $storage): int
    {
        if (! filter_var(config('media.retention_prune_enabled', true), FILTER_VALIDATE_BOOLEAN)) {
            $this->info('Retention prune disabled.');

            return self::SUCCESS;
        }

        $limit = max(1, (int) $this->option('limit'));
        $pruned = $storage->pruneExpired($limit);
        $this->info("Pruned {$pruned} expired media asset(s).");

        return self::SUCCESS;
    }
}
