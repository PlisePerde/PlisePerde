<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Operations\HeartbeatPing;
use App\Services\Operations\SchedulerHeartbeat;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('ops:heartbeat')]
#[Description('Record the scheduler heartbeat in the cache and ping the outside cron monitor')]
final class OpsHeartbeat extends Command
{
    public function handle(SchedulerHeartbeat $heartbeat, HeartbeatPing $ping): int
    {
        $this->components->info('Heartbeat recorded at '.$heartbeat->record()->toIso8601String());
        $ping->send();

        return self::SUCCESS;
    }
}
