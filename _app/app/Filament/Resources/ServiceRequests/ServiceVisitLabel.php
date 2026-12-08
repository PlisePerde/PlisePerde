<?php

declare(strict_types=1);

namespace App\Filament\Resources\ServiceRequests;

use App\Filament\Resources\Appointments\AppointmentResource;
use App\Models\Appointment;
use App\Services\Localization\ShopClock;
use stdClass;

/**
 * A service visit as staff read it: the shop's wall clock and the status in words, with a link to the appointment.
 */
final class ServiceVisitLabel
{
    public static function of(?object $visit): ?string
    {
        if (! $visit instanceof stdClass) {
            return null;
        }

        $when = $visit->scheduled_start_at === null ? null : app(ShopClock::class)->panelDateTime($visit->scheduled_start_at.' UTC');

        return implode(' · ', array_filter([$when, (string) __('admin.appointments.statuses.'.$visit->status)]));
    }

    public static function url(?int $appointmentId): ?string
    {
        $appointment = $appointmentId === null ? null : Appointment::query()->find($appointmentId);

        return $appointment instanceof Appointment && AppointmentResource::canView($appointment) ? AppointmentResource::getUrl('view', ['record' => $appointment]) : null;
    }
}
