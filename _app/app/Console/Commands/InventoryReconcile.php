<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Inventory\StockReconciler;
use App\Services\Orders\OrderTotalsReconciler;
use App\Services\Reconciliation\Checks\InventoryCheck;
use App\Services\Reconciliation\Checks\OrderAmountsCheck;
use App\Services\Reconciliation\Checks\TaxComponentsCheck;
use App\Services\Reconciliation\ReconciliationRunner;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('inventory:reconcile')]
#[Description('Check stock and order money equations, record differences and alert staff')]
final class InventoryReconcile extends Command
{
    public function handle(ReconciliationRunner $runner, InventoryCheck $stockCheck, OrderAmountsCheck $amountsCheck, TaxComponentsCheck $taxCheck, StockReconciler $stockReconciler, OrderTotalsReconciler $totalsReconciler): int
    {
        // The same comparisons feed the staff review list and the M11 and M27 alerts (MON-06).
        $runner->run($stockCheck);
        $runner->run($amountsCheck);
        $runner->run($taxCheck);
        $stock = $stockReconciler->findings();
        $amounts = $totalsReconciler->findings();

        if ($stock === [] && $amounts === []) {
            $this->components->info('Stock and order amounts are consistent.');

            return self::SUCCESS;
        }

        if ($stock !== []) {
            $this->table(['material_id', 'check', 'expected', 'actual'], $stock);
        }

        if ($amounts !== []) {
            $this->table(['order_id', 'check', 'expected', 'actual'], $amounts);
        }

        return self::FAILURE;
    }
}
