<?php

declare(strict_types=1);

namespace App\Authorization;

use App\Enums\OrderStatus;
use App\Enums\StaffRole;
use App\Models\User;

/**
 * Which order steps a staff member may take by hand (roles-permissions.md §3.2, change_order_status): the workshop only moves its own
 * work (production, quality check, packing) and the installer only confirms a delivery. Every other role follows the status table.
 */
final class OrderTransitionAuthority
{
    public static function allows(User $actor, OrderStatus $from, OrderStatus $to): bool
    {
        if ($actor->hasRole(StaffRole::Workshop->value)) {
            return ($from === OrderStatus::InProduction && $to === OrderStatus::QualityCheck)
                || ($from === OrderStatus::QualityCheck && $to === OrderStatus::Packed);
        }

        if ($actor->hasRole(StaffRole::Installer->value)) {
            return $from === OrderStatus::Shipped && $to === OrderStatus::Delivered;
        }

        return true;
    }
}
