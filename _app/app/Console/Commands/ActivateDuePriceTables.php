<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Pricing\ScheduledPriceActivation;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('price-tables:activate-due')]
#[Description('Put in force the price tables whose scheduled time has come')]
final class ActivateDuePriceTables extends Command
{
    public function handle(ScheduledPriceActivation $schedule): int
    {
        $this->components->info("Activated {$schedule->activateDue()} scheduled price tables.");

        return self::SUCCESS;
    }
}
