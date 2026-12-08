<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Inventory\StockAlertService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('inventory:alerts')]
#[Description('Open, escalate or resolve low-stock alerts')]
final class InventoryAlerts extends Command
{
    public function handle(StockAlertService $alerts): int
    {
        $result = $alerts->evaluate();
        $this->components->info("Opened {$result['opened']}, escalated {$result['escalated']}, resolved {$result['resolved']}.");

        return self::SUCCESS;
    }
}
