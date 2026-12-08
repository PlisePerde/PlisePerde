<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Automations\BackInStockService;
use App\Settings\AutomationSettings;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('automations:back-in-stock')]
#[Description('Close stock notifications of unavailable products and notify subscribers whose product can be bought again (OTM-23, OTM-24)')]
final class AutomationsBackInStock extends Command
{
    public function handle(BackInStockService $service, AutomationSettings $settings): int
    {
        $closed = $service->closeUnavailableProducts();
        $sent = $settings->back_in_stock_enabled === true ? $service->notifyDue() : 0;
        $this->components->info("Closed {$closed}, notified {$sent}.");

        return self::SUCCESS;
    }
}
