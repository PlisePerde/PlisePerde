<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Shipping\CarrierRegistry;
use App\Services\Shipping\StaleShipmentAlert;
use App\Services\Shipping\TrackingPoller;
use App\Services\Shipping\TrackingSchedule;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('shipping:poll-tracking')]
#[Description('Update open shipments from the carriers')]
final class ShipmentsTrack extends Command
{
    public function handle(TrackingPoller $poller, CarrierRegistry $registry, TrackingSchedule $schedule, StaleShipmentAlert $stale): int
    {
        $carriers = $registry->all();
        $schedule->ran();

        $this->components->info("Read {$poller->poll($carriers)} shipments, reported {$stale->run()} unresolved.");

        return self::SUCCESS;
    }
}
