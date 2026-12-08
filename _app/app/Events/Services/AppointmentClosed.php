<?php

declare(strict_types=1);

namespace App\Events\Services;

use App\Models\Appointment;

/**
 * A visit has ended for good: it was completed or cancelled. Raised after the status change is committed, so whatever reacts
 * to it (for example the production hold, HZM-13) never sees a change that is rolled back.
 */
final readonly class AppointmentClosed
{
    public function __construct(public Appointment $appointment) {}
}
