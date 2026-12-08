<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Inventory\ExpiredReservationReleaser;
use App\Services\Orders\PendingOrderExpiry;
use App\Services\Payments\BankTransferPayments;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('reservations:release-expired')]
#[Description('Release stock reservations whose payment window has passed')]
final class ReleaseExpiredReservations extends Command
{
    public function handle(BankTransferPayments $transfers, PendingOrderExpiry $orders, ExpiredReservationReleaser $releaser): int
    {
        $this->components->info("Expired {$transfers->expireDue()} bank transfer orders.");
        $this->components->info("Cancelled {$orders->cancelExpired()} unpaid orders.");
        $this->components->info("Released {$releaser->release()} reservations.");

        return self::SUCCESS;
    }
}
