<?php

declare(strict_types=1);

namespace App\Services\Services;

use App\Enums\AppointmentKind;
use App\Enums\AppointmentStatus;
use App\Settings\ServiceSettings;
use Illuminate\Support\Facades\DB;

/**
 * The production hold of an order that bought an on-site measurement (HZM-13, Q-48 recommendation): its jobs open but stay
 * off the calendar and cannot start until the measurement visit is over, so no material is cut to an estimated size. A visit that
 * is completed or cancelled ends the hold; `services.hold_production_until_measured` switches the rule off.
 */
final readonly class MeasurementGate
{
    public function __construct(private ServiceSettings $settings) {}

    public function waiting(int $orderId): bool
    {
        if (! $this->settings->hold_production_until_measured) {
            return false;
        }

        return DB::table('appointments')->where('order_id', $orderId)->where('kind', AppointmentKind::Measurement->value)->whereNotIn('status', [AppointmentStatus::Completed->value, AppointmentStatus::Cancelled->value])->exists();
    }
}
