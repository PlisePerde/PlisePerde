<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * What an appointment is for (`appointments.kind`); config/appointments.php lists the same values with their durations and areas.
 */
enum AppointmentKind: string
{
    case Measurement = 'measurement';
    case Survey = 'survey';
    case Installation = 'installation';
    case ShowroomVisit = 'showroom_visit';
    case ServiceVisit = 'service_visit';
}
