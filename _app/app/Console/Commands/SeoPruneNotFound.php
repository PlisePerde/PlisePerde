<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Seo\NotFoundRecorder;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('seo:prune-not-found')]
#[Description('Delete 404 counters not seen or resolved for seo.not_found_retention_days (docs/04-database/data-retention.md)')]
final class SeoPruneNotFound extends Command
{
    public function handle(NotFoundRecorder $recorder): int
    {
        $days = config('seo.not_found_retention_days');

        if (! is_int($days) || $days < 1) {
            $this->components->info('No retention period is set; nothing deleted.');

            return self::SUCCESS;
        }

        $this->components->info($recorder->prune($days).' 404 counters deleted.');

        return self::SUCCESS;
    }
}
