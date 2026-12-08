<?php

declare(strict_types=1);

namespace App\Services\Services;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;

/**
 * Upcoming booked visits that no longer fit the opening hours as they are now set. Changing the hours keeps the visits; the
 * admin is shown which ones they are, as for a closed district (UncoveredAppointments).
 */
final readonly class OutsideHoursAppointments
{
    private const int LIMIT = 50;

    public function __construct(private ShopHours $hours) {}

    /**
     * @return list<string> short codes of the affected visits, earliest first
     */
    public function codes(): array
    {
        $codes = [];

        $booked = Appointment::query()->whereIn('status', [AppointmentStatus::Confirmed->value, AppointmentStatus::Rescheduled->value])
            ->whereNotNull('scheduled_start_at')->whereNotNull('scheduled_end_at')->where('scheduled_start_at', '>=', now())
            ->orderBy('scheduled_start_at')->orderBy('id')->limit(self::LIMIT * 10)->get(['public_id', 'scheduled_start_at', 'scheduled_end_at']);

        foreach ($booked as $appointment) {
            if ($appointment->scheduled_start_at !== null && $appointment->scheduled_end_at !== null && ! $this->hours->covers($appointment->scheduled_start_at, $appointment->scheduled_end_at)) {
                $codes[] = substr($appointment->public_id, -8);
            }
        }

        return array_slice($codes, 0, self::LIMIT);
    }
}
