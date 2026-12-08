<?php

declare(strict_types=1);

namespace App\Services\Services;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;

/**
 * Open visits whose address is outside the service area as it is now set. Closing a district keeps its booked visits; the
 * admin is shown which ones they are (services-appointments.md boundary "Admin bir ilçeyi kapatır").
 */
final readonly class UncoveredAppointments
{
    private const int LIMIT = 50;

    public function __construct(private ServiceArea $area) {}

    /**
     * @return list<string> short codes of the affected visits, earliest first
     */
    public function codes(): array
    {
        $open = Appointment::query()->whereIn('status', [AppointmentStatus::Requested->value, AppointmentStatus::Confirmed->value, AppointmentStatus::Rescheduled->value])
            ->whereIn('kind', config()->array('appointments.area_kinds'))->whereNotNull('district_id')->orderBy('scheduled_start_at')->orderBy('id')->limit(self::LIMIT * 10)->get(['public_id', 'province_id', 'district_id']);
        $codes = [];
        $covered = [];

        foreach ($open as $appointment) {
            $key = $appointment->province_id.':'.$appointment->district_id;
            $covered[$key] ??= $this->area->covers($appointment->province_id, $appointment->district_id);

            if (! $covered[$key]) {
                $codes[] = substr($appointment->public_id, -8);
            }
        }

        return array_slice($codes, 0, self::LIMIT);
    }
}
