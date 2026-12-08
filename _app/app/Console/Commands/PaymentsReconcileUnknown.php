<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Payments\PaymentProviders;
use App\Services\Payments\UnknownPaymentReconciler;
use App\Services\Payments\UnknownRefundReconciler;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('payments:reconcile-unknown')]
#[Description('Ask the payment providers about payments and refunds whose result is still unknown')]
final class PaymentsReconcileUnknown extends Command
{
    public function handle(PaymentProviders $providers, UnknownPaymentReconciler $payments, UnknownRefundReconciler $refunds): int
    {
        $drivers = $providers->all();

        $this->components->info("Resolved {$payments->reconcile($drivers, $providers->hosted())} attempts.");
        $this->components->info("Resolved {$refunds->reconcile($providers->refunders())} refunds.");

        return self::SUCCESS;
    }
}
