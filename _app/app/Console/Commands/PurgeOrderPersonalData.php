<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Privacy\Retention\RetentionRun;
use App\Services\Privacy\Retention\Steps\OrderContactStep;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * The order-contact step of `privacy:purge` on its own: until `retention.order_personal_data_retention_years` or the counsel's
 * confirmation date is set it only reports how many orders are past the recommended period (dry run, RET-02).
 */
#[Signature('privacy:purge-order-contacts')]
#[Description('Anonymise order contact and address copies past their legal retention period (reports only until the period is confirmed)')]
final class PurgeOrderPersonalData extends Command
{
    public function handle(RetentionRun $run): int
    {
        $result = $run->runStep(OrderContactStep::class);
        $this->components->info($result['mode'] === 'ended'
            ? "Anonymised {$result['rows']} order(s)."
            : "Dry run, the retention period is not confirmed: {$result['rows']} order(s) are past the recommended period.");

        return self::SUCCESS;
    }
}
