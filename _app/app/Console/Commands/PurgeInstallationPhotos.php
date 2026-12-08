<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Privacy\InstallationPhotoPurger;
use App\Settings\RetentionSettings;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Deletes visit photos older than `retention.installation_photo_retention_months`; does nothing while that setting is empty.
 */
#[Signature('privacy:purge-installation-photos')]
#[Description('Delete visit photos that are past their retention period (does nothing while the period is not set)')]
final class PurgeInstallationPhotos extends Command
{
    public function handle(InstallationPhotoPurger $purger, RetentionSettings $retention): int
    {
        if ($retention->installation_photo_retention_months === null) {
            $this->components->info('No installation photo retention period is set; nothing purged.');

            return self::SUCCESS;
        }

        $this->components->info("Deleted {$purger->purge()} photo(s).");

        return self::SUCCESS;
    }
}
