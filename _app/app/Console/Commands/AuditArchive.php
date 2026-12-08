<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Audit\Archive\AuditArchiver;
use App\Services\Backup\BackupNotifier;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Throwable;

#[Signature('audit:archive')]
#[Description('Copy the new audit log entries to the offsite backup places with a digest chain')]
final class AuditArchive extends Command
{
    public function handle(AuditArchiver $archiver, BackupNotifier $notifier): int
    {
        try {
            $segments = $archiver->run();
        } catch (Throwable $exception) {
            report($exception);
            $notifier->unhealthy(['audit archive: '.$exception->getMessage()]);

            return self::FAILURE;
        }

        $this->components->info($segments === null ? 'No offsite place and archive password are set up; nothing was copied.' : "Wrote {$segments} audit archive segments.");

        return self::SUCCESS;
    }
}
