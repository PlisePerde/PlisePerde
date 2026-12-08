<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\ListsValues;

/**
 * Where a visit stands (`appointments.status`); the allowed moves are in config/appointments.php.
 */
enum AppointmentStatus: string
{
    use ListsValues;

    case Requested = 'requested';
    case Confirmed = 'confirmed';
    case Rescheduled = 'rescheduled';
    case InProgress = 'in_progress';
    case Completed = 'completed';
    case Disputed = 'disputed';
    case NoShow = 'no_show';
    case Cancelled = 'cancelled';
}
