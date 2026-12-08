<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Messaging\SmsBalanceMonitor;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('sms:check-balance')]
#[Description('Warn the staff when the SMS credit is below the alert threshold')]
final class SmsCheckBalance extends Command
{
    public function handle(SmsBalanceMonitor $monitor): int
    {
        $low = $monitor->check();
        $this->components->info($low === null ? 'SMS credit is fine or not watched.' : "SMS credit is low: {$low}.");

        return self::SUCCESS;
    }
}
