<?php

declare(strict_types=1);

namespace App\Listeners\Services;

use App\Actions\Services\ReleaseMeasuredOrder;
use App\Events\Services\AppointmentClosed;

/**
 * Lets the order of an ended measurement visit continue to production when nothing else holds it (HZM-13).
 */
final readonly class ReleaseMeasuredOrderOnClose
{
    public function __construct(private ReleaseMeasuredOrder $release) {}

    public function handle(AppointmentClosed $event): void
    {
        $this->release->handle($event->appointment);
    }
}
