<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Payments\PaymentWebhookRetry;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('payments:retry-webhooks')]
#[Description('Apply stored payment notifications whose payment record was not there yet')]
final class PaymentsRetryWebhooks extends Command
{
    public function handle(PaymentWebhookRetry $retry): int
    {
        $this->components->info($retry->retryDue().' notifications taken up.');

        return self::SUCCESS;
    }
}
