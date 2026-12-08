<?php

declare(strict_types=1);

namespace App\Services\Services;

use App\Models\Appointment;
use App\Services\Messaging\MessageKey;
use App\Services\Messaging\RecipientTimezone;
use App\Services\Messaging\TransactionalSms;
use App\Settings\GeneralSettings;
use Throwable;

/**
 * The SMS half of the visit messages (catalogue "appointment_status" and "appointment_reminder", HZM-24). A failure is
 * reported and never undoes the change or the reminder run.
 */
final readonly class AppointmentSms
{
    public function __construct(private TransactionalSms $sms, private GeneralSettings $general, private RecipientTimezone $zones) {}

    /**
     * @param  'confirmed'|'rescheduled'|'cancelled'  $status
     */
    public function status(Appointment $appointment, string $status): void
    {
        $this->queue('appointment_status', $appointment, $status.'-'.$appointment->version, ['status' => (string) __('sms.appointment_states.'.$status, [], $appointment->locale)]);
    }

    public function reminder(Appointment $appointment, int $hoursBefore): void
    {
        $this->queue('appointment_reminder', $appointment, $hoursBefore.'h-'.$appointment->version, []);
    }

    /**
     * @param  array<string, string>  $extra
     */
    private function queue(string $templateKey, Appointment $appointment, string $step, array $extra): void
    {
        try {
            $zone = $appointment->order_id === null ? $this->zones->forUser($appointment->user_id) : $this->zones->forOrder($appointment->order_id, $appointment->user_id);
            $start = $appointment->scheduled_start_at?->copy()->setTimezone($this->general->timezone);
            $start?->locale($appointment->locale);
            $when = $start?->isoFormat('LLL') ?? '';

            $this->sms->queue($templateKey, $appointment->locale, $appointment->contact_phone, ['brand' => $this->general->brand_name, 'when' => $when === '' ? '-' : $when, ...$extra],
                MessageKey::of($templateKey, 'appointment', $appointment->public_id, $step, 'sms'), null, $zone);
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
