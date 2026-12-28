<?php

namespace App\Console\Commands;

use App\Actions\EvaluateBadgeConditions;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('forum:evaluate-badge-conditions')]
#[Description('Reevaluate all automatic badge conditions')]
class EvaluateBadgeConditionsCommand extends Command
{
    public function handle(EvaluateBadgeConditions $evaluator): int
    {
        $evaluator->all();
        $this->info('Badge conditions evaluated.');

        return self::SUCCESS;
    }
}
