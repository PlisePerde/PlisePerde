<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Services\AppointmentReminders;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('appointments:remind')]
#[Description('Send the appointment reminders that are due')]
final class AppointmentsRemind extends Command
{
    public function handle(AppointmentReminders $reminders): int
    {
        $this->components->info("Sent {$reminders->run()} reminders.");

        return self::SUCCESS;
    }
}
