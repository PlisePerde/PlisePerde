<?php

declare(strict_types=1);

namespace App\Services\Services;

use App\Enums\AppointmentKind;
use App\Enums\AppointmentStatus;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * An installation the customer did not accept (HZM-41), e.g. a damaged product: the order is not delivered yet, but a
 * return or exchange for the shop's fault may be opened (services-appointments.md boundary "hasarlı ürün").
 */
final readonly class DisputedInstallation
{
    public function exists(int $orderId): bool
    {
        return DB::table('appointments')->where('order_id', $orderId)->where('kind', AppointmentKind::Installation->value)->where('status', AppointmentStatus::Disputed->value)->exists();
    }

    /**
     * @return Builder the ids of the orders with a disputed installation
     */
    public function orderIds(): Builder
    {
        return DB::table('appointments')->where('kind', AppointmentKind::Installation->value)->where('status', AppointmentStatus::Disputed->value)->whereNotNull('order_id')->select('order_id');
    }
}
