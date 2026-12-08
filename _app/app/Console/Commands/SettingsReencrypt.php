<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Security\EncryptedDataRotator;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('settings:reencrypt {--dry-run : Only report which values can be opened}')]
#[Description('Rewrite every encrypted setting and column with the current APP_KEY (the old key must be in APP_PREVIOUS_KEYS)')]
final class SettingsReencrypt extends Command
{
    public function handle(EncryptedDataRotator $rotator): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $result = $rotator->rotate($dryRun);

        foreach ($result['unreadable'] as $place) {
            $this->components->error('No key opens '.$place.'; it was left unchanged. Add the key it was written with to APP_PREVIOUS_KEYS.');
        }

        $this->components->info($result['rewritten'].($dryRun ? ' encrypted value(s) can be rewritten, ' : ' encrypted value(s) rewritten, ').count($result['unreadable']).' unreadable.');

        return $result['unreadable'] === [] ? self::SUCCESS : self::FAILURE;
    }
}
