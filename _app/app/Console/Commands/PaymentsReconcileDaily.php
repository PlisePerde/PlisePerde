<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Payments\DailyPaymentReconciliation;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('payments:reconcile-daily')]
#[Description('Compare payment records with each other and with the providers; differences go to the review queue')]
final class PaymentsReconcileDaily extends Command
{
    public function handle(DailyPaymentReconciliation $reconciliation): int
    {
        $failed = false;

        foreach ($reconciliation->run() as $check => $new) {
            if ($new === null) {
                $failed = true;
                $this->components->error("{$check}: failed.");

                continue;
            }

            $this->components->info("{$check}: {$new} new findings.");
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
