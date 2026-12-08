<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Privacy\Retention\RetentionRun;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * `privacy:purge` (RET-09). `--dry-run` only counts, whatever the settings say.
 */
#[Signature('privacy:purge {--dry-run : only count what is due}')]
#[Description('Run the periodic data destruction; categories that wait for legal confirmation are only counted')]
final class PurgeRetention extends Command
{
    public function handle(RetentionRun $run): int
    {
        $report = $run->run((bool) $this->option('dry-run'));
        $this->table(['category', 'mode', 'rows'], $report);

        return self::SUCCESS;
    }
}
