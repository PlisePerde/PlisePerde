<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Returns\ReturnShipmentWait;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * The daily reminder for return parcels that were not sent (returns.shipment_wait_days); nothing happens while it is empty.
 */
#[Signature('returns:remind-shipments')]
#[Description('Remind customers who have not sent their return parcel and tell staff about overdue ones')]
final class RemindReturnShipmentsCommand extends Command
{
    public function handle(ReturnShipmentWait $wait): int
    {
        $this->components->info("Sent {$wait->remind()} reminder(s).");

        return self::SUCCESS;
    }
}
