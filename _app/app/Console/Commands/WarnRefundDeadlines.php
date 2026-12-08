<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Returns\RefundDeadlines;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('returns:refund-deadlines')]
#[Description('Warn the staff who pay refunds about statutory refund deadlines (withdrawals and orders that cannot be performed) that are near or past')]
final class WarnRefundDeadlines extends Command
{
    public function handle(RefundDeadlines $deadlines): int
    {
        $this->components->info("Announced {$deadlines->warn()} refund deadline(s).");

        return self::SUCCESS;
    }
}
