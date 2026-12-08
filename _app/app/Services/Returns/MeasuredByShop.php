<?php

declare(strict_types=1);

namespace App\Services\Returns;

use App\Enums\AppointmentStatus;
use Illuminate\Support\Facades\DB;

/**
 * Whether the shop's own team measured an order on site: then a wrong size is the shop's fault (IAD-09). Also shown to staff
 * who decide the return.
 */
final readonly class MeasuredByShop
{
    public function for(int $orderId): bool
    {
        return DB::table('appointments')->where('order_id', $orderId)->where('kind', 'measurement')->where('status', AppointmentStatus::Completed->value)->exists();
    }
}
