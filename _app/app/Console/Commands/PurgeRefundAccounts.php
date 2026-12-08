<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Privacy\RefundAccountPurger;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Deletes the full IBAN of refunds past the record retention period; the last four digits stay (data-retention.md, IAD-29).
 */
#[Signature('privacy:purge-refund-accounts')]
#[Description('Delete refund IBANs past the record retention period (the last four digits stay)')]
final class PurgeRefundAccounts extends Command
{
    public function handle(RefundAccountPurger $purger): int
    {
        $this->components->info("Purged {$purger->purge()} IBAN(s).");

        return self::SUCCESS;
    }
}
