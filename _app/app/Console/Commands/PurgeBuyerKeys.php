<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Privacy\Retention\RetentionRun;
use App\Services\Privacy\Retention\Steps\BuyerKeyStep;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * The buyer-key step of `privacy:purge` on its daily schedule (KMP-19b, ADR-0139): same period, same confirmation gate (RET-02).
 */
#[Signature('privacy:purge-buyer-keys')]
#[Description('Delete order buyer keys past their retention period (reports only until the period is confirmed)')]
final class PurgeBuyerKeys extends Command
{
    public function handle(RetentionRun $run): int
    {
        $result = $run->runStep(BuyerKeyStep::class);
        $this->components->info($result['mode'] === 'ended'
            ? "Deleted {$result['rows']} buyer key(s)."
            : "Dry run, the retention period is not confirmed: {$result['rows']} buyer key(s) are past it.");

        return self::SUCCESS;
    }
}
