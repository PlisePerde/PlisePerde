<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Automations\BankTransferReminderAutomation;
use Carbon\CarbonImmutable;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('automations:bank-transfer-reminders')]
#[Description('Remind customers whose bank transfer has not arrived, retrying failed reminders (OTM-50…53)')]
final class AutomationsBankTransferReminders extends Command
{
    public function handle(BankTransferReminderAutomation $automation): int
    {
        $this->components->info('Sent '.$automation->run(CarbonImmutable::now()).' reminder(s).');

        return self::SUCCESS;
    }
}
