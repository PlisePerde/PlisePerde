<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Privacy\DealerApplicationPurger;
use App\Settings\RetentionSettings;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Anonymises dealer applications decided longer ago than `retention.dealer_application_retention_years`; does nothing while
 * that setting is empty.
 */
#[Signature('privacy:purge-dealer-applications')]
#[Description('Anonymise decided dealer applications past their retention period (does nothing while the period is not set)')]
final class PurgeDealerApplications extends Command
{
    public function handle(DealerApplicationPurger $purger, RetentionSettings $retention): int
    {
        if ($retention->dealer_application_retention_years === null) {
            $this->components->info('No dealer application retention period is set; nothing purged.');

            return self::SUCCESS;
        }

        $this->components->info("Anonymised {$purger->purge()} dealer application(s).");

        return self::SUCCESS;
    }
}
