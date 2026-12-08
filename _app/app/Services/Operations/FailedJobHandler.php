<?php

declare(strict_types=1);

namespace App\Services\Operations;

use App\Models\FailedJob;
use App\Services\Audit\AuditLogger;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

/**
 * Tries a failed job again or takes it off the list (DC-01). The row is locked while the command runs, so two people pressing the
 * same line at once cannot both succeed: the second finds the record gone, and only the first writes an audit entry.
 */
final readonly class FailedJobHandler
{
    public const string HANDLED = 'handled';

    public const string GONE = 'gone';

    public const string NOT_HANDLED = 'not_handled';

    public function __construct(private AuditLogger $audit) {}

    public function retry(string $uuid): string
    {
        return $this->handle($uuid, 'queue:retry', ['id' => [$uuid]], 'failed_job_retried');
    }

    public function forget(string $uuid): string
    {
        return $this->handle($uuid, 'queue:forget', ['id' => $uuid], 'failed_job_removed');
    }

    /**
     * @param  array<string, mixed>  $arguments
     * @return self::HANDLED|self::GONE|self::NOT_HANDLED
     */
    private function handle(string $uuid, string $command, array $arguments, string $event): string
    {
        return DB::transaction(function () use ($uuid, $command, $arguments, $event): string {
            $record = FailedJob::query()->where('uuid', $uuid)->lockForUpdate()->first();

            if (! $record instanceof FailedJob) {
                return self::GONE;
            }

            if (Artisan::call($command, $arguments) !== 0 || FailedJob::query()->where('uuid', $uuid)->exists()) {
                return self::NOT_HANDLED;
            }

            $this->audit->record('operations', $event, 'Failed job handled', ['uuid' => $uuid, 'job' => FailedJobSummary::jobName($record->payload)]);

            return self::HANDLED;
        });
    }
}
