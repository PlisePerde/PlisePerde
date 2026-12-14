<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Store\VersionStructure;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('version:check {--stamp : Record the current structure as the last release (after adding a record, or when the change needs none)}')]
#[Description('Tell whether the look or structure changed since the last version history record (docs/05-storefront/page-map.md)')]
final class VersionCheckCommand extends Command
{
    public function handle(VersionStructure $structure): int
    {
        if ($this->option('stamp')) {
            $this->components->info('Recorded '.$structure->stamp());

            return self::SUCCESS;
        }

        if ($structure->isCurrent()) {
            $this->components->info('The version history is up to date.');

            return self::SUCCESS;
        }

        $this->components->warn('Views, styles or routes changed since the last record: add a release at the END of config/version_history.php (5 languages), or run version:check --stamp when a visitor would not notice it.');

        return self::FAILURE;
    }
}
