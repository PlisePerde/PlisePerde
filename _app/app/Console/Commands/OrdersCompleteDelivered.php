<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Orders\DeliveredOrderCompletion;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('orders:complete-delivered')]
#[Description('Complete delivered orders once the configured waiting time has passed')]
final class OrdersCompleteDelivered extends Command
{
    public function handle(DeliveredOrderCompletion $completion): int
    {
        $this->components->info("Completed {$completion->complete()} orders.");

        return self::SUCCESS;
    }
}
