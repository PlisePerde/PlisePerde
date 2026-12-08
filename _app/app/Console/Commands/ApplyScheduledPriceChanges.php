<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Pricing\BulkPriceSchedule;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('prices:apply-scheduled')]
#[Description('Apply the bulk price changes whose time has come')]
final class ApplyScheduledPriceChanges extends Command
{
    public function handle(BulkPriceSchedule $changes): int
    {
        $this->components->info("Applied {$changes->runDue()} scheduled price changes.");

        return self::SUCCESS;
    }
}
