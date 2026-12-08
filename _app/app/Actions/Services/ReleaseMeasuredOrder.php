<?php

declare(strict_types=1);

namespace App\Actions\Services;

use App\Enums\AppointmentKind;
use App\Models\Appointment;
use App\Models\Order;
use App\Services\Production\ProductionJobOpener;
use App\Services\Services\MeasurementGate;

/**
 * A measurement visit has ended: if nothing else holds the order, its waiting production jobs go on the calendar (HZM-13).
 */
final readonly class ReleaseMeasuredOrder
{
    public function __construct(private MeasurementGate $gate, private ProductionJobOpener $jobs) {}

    /**
     * @return int jobs put on the calendar
     */
    public function handle(Appointment $appointment): int
    {
        $order = $appointment->kind === AppointmentKind::Measurement->value && $appointment->order_id !== null ? Order::query()->find($appointment->order_id) : null;

        if (! $order instanceof Order || $this->gate->waiting($order->id)) {
            return 0;
        }

        return $this->jobs->scheduleWaiting($order);
    }
}
