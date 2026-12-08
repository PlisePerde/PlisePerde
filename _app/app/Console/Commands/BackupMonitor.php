<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Backup\BackupNotifier;
use App\Services\Backup\Health\BackupHealthChecker;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('backup:monitor')]
#[Description('Check backup age, size and destinations; send the alert mail when something is wrong')]
final class BackupMonitor extends Command
{
    public function handle(BackupHealthChecker $checker, BackupNotifier $notifier): int
    {
        $report = $checker->check();

        foreach ($report->warnings as $warning) {
            $this->components->warn($warning);
        }

        if ($report->healthy()) {
            $this->components->info('All backups are healthy.');

            return self::SUCCESS;
        }

        foreach ($report->issueLines() as $line) {
            $this->components->error($line);
        }

        $notifier->unhealthy($report->issueLines());

        return self::FAILURE;
    }
}
