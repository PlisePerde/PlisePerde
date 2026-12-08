<?php

declare(strict_types=1);

namespace App\Services\Services;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Settings\AutomationSettings;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Sends the "visit is coming" reminders (HZM-24). For each configured lead time (hours before the visit) a confirmed visit gets
 * one reminder once it is inside that window: by e-mail, or by text message to a mobile phone when the customer gave no e-mail.
 * The unique row per appointment and lead time makes repeated runs harmless, and a reminder whose time has already passed is
 * never sent late.
 */
final readonly class AppointmentReminders
{
    public function __construct(private AutomationSettings $settings, private AppointmentReminderDelivery $delivery) {}

    public function run(): int
    {
        $sent = 0;
        $leads = array_values(array_filter(array_map(intval(...), $this->settings->appointment_reminder_hours ?? config()->array('appointments.default_reminder_hours')), static fn (int $hours): bool => $hours > 0));
        rsort($leads);

        foreach ($leads as $hours) {
            $due = Appointment::query()->whereIn('status', [AppointmentStatus::Confirmed->value, AppointmentStatus::Rescheduled->value])
                ->where('scheduled_start_at', '>', now())->where('scheduled_start_at', '<=', now()->addHours($hours))
                ->whereNotExists(static fn ($query) => $query->select(DB::raw(1))->from('appointment_reminders')->whereColumn('appointment_reminders.appointment_id', 'appointments.id')->where('appointment_reminders.hours_before', $hours))
                ->orderBy('id')->get();

            foreach ($due as $appointment) {
                try {
                    DB::table('appointment_reminders')->insert(['appointment_id' => $appointment->id, 'hours_before' => $hours, 'sent_at' => now()]);
                } catch (UniqueConstraintViolationException) {
                    continue;
                }

                try {
                    if (! $this->delivery->send($appointment, $hours)) {
                        continue;
                    }
                } catch (Throwable $exception) {
                    // The row only records a sent reminder: a failed send is released so the next run tries again, and one bad address never stops the round.
                    DB::table('appointment_reminders')->where('appointment_id', $appointment->id)->where('hours_before', $hours)->delete();
                    report($exception);

                    continue;
                }

                $sent++;
            }
        }

        return $sent;
    }
}
