<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Orders\OrderTotalsReconciler;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('orders:reconcile')]
#[Description('Check that order totals equal the sums of their lines and tax components')]
final class OrdersReconcile extends Command
{
    public function handle(OrderTotalsReconciler $reconciler): int
    {
        $findings = $reconciler->findings();

        if ($findings === []) {
            $this->components->info('Order totals are consistent.');

            return self::SUCCESS;
        }

        $this->table(['order_id', 'check', 'expected', 'actual'], $findings);

        return self::FAILURE;
    }
}
