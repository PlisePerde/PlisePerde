<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Privacy\Retention\RetentionRun;
use App\Services\Privacy\Retention\Steps\CodRefusalStep;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * The cash-on-delivery refusal step of `privacy:purge` on its daily schedule (ADR-0139); deleting a refusal lifts its block.
 */
#[Signature('cod-refusals:prune')]
#[Description('Delete cash-on-delivery refusals past their retention period (reports only until the period is confirmed)')]
final class CashOnDeliveryRefusalsPrune extends Command
{
    public function handle(RetentionRun $run): int
    {
        $result = $run->runStep(CodRefusalStep::class);
        $this->components->info($result['mode'] === 'ended'
            ? "{$result['rows']} cash-on-delivery refusals deleted."
            : "Dry run, the retention period is not confirmed: {$result['rows']} cash-on-delivery refusals are past it.");

        return self::SUCCESS;
    }
}
