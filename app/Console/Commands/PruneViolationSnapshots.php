<?php

namespace App\Console\Commands;

use App\Services\ExamViolationSnapshotService;
use Illuminate\Console\Command;

class PruneViolationSnapshots extends Command
{
    protected $signature = 'violations:prune-snapshots';

    protected $description = 'Delete expired exam violation face and screen snapshots';

    public function handle(ExamViolationSnapshotService $snapshotService): int
    {
        $deleted = $snapshotService->pruneExpired();

        $this->info("Pruned snapshots for {$deleted} violation record(s).");

        return self::SUCCESS;
    }
}
