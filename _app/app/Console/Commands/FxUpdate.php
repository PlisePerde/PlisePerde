<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Regions\FxSchedule;
use App\Services\Regions\FxUpdater;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('fx:update {--force : Ignore the weekday and the update time}')]
#[Description('Fetch the newest exchange rates once the daily publication time has passed, retrying a failed read')]
final class FxUpdate extends Command
{
    public function handle(FxUpdater $updater, FxSchedule $schedule): int
    {
        if (! $this->option('force') && ! $schedule->isDue()) {
            $this->components->info('Not due yet.');

            return self::SUCCESS;
        }

        $result = $updater->run();
        $schedule->record($result['failed'] === 0);
        $this->components->info("Updated {$result['updated']}, failed {$result['failed']}, marked stale {$result['stale']}.");

        return $result['failed'] > 0 ? self::FAILURE : self::SUCCESS;
    }
}
