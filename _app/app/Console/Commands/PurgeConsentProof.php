<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Privacy\ConsentProofPurger;
use App\Services\Privacy\Retention\RetentionPeriods;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Anonymises the proof of commercial-message consents that ended more than `retention.consent_proof_retention_years` ago (IYS-23).
 * It does nothing while that setting is empty.
 */
#[Signature('privacy:purge-consents')]
#[Description('Anonymise consent proof that is past its retention period (does nothing while the period is not set)')]
final class PurgeConsentProof extends Command
{
    public function handle(ConsentProofPurger $purger, RetentionPeriods $periods): int
    {
        if (! $periods->isSet('consent_proof_retention_years') && ! $periods->confirmed()) {
            $this->components->info('No consent proof retention period is set; nothing purged.');

            return self::SUCCESS;
        }

        $this->components->info("Anonymised {$purger->purge()} consent row(s).");

        return self::SUCCESS;
    }
}
