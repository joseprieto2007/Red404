<?php

namespace App\Console\Commands;

use App\Actions\SyncMetricBadges;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('forum:sync-badges')]
#[Description('Recalculate metric badge levels for every account')]
class SyncBadges extends Command
{
    public function handle(SyncMetricBadges $syncMetricBadges): int
    {
        $syncMetricBadges->all();
        $this->info('Metric badge levels synchronized.');

        return self::SUCCESS;
    }
}
