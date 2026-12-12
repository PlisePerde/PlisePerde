<?php

declare(strict_types=1);

namespace App\Listeners;

use Illuminate\Console\Events\ScheduledBackgroundTaskFinished;
use Illuminate\Support\Facades\Log;

/**
 * A scheduled task started in the background has its output sent to /dev/null and the scheduler prints "DONE" for the start, so a
 * run that ends with an error code would stay unseen. The exit code reaches the log here.
 */
final class ReportFailedBackgroundTask
{
    public function handle(ScheduledBackgroundTaskFinished $event): void
    {
        $exitCode = (int) $event->task->exitCode;

        if ($exitCode === 0) {
            return;
        }

        Log::error('Scheduled background task failed.', ['command' => $event->task->command, 'exit_code' => $exitCode]);
    }
}
