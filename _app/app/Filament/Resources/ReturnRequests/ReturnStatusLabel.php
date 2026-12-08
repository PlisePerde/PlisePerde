<?php

declare(strict_types=1);

namespace App\Filament\Resources\ReturnRequests;

use App\Enums\ReturnStatus;
use App\Enums\ReturnTransitionReason;

/**
 * The status text staff read: a request resolved without a pick-up passes through `received` for the state machine, but never reads
 * as "received" (TD-187, IAD-26).
 */
final class ReturnStatusLabel
{
    public static function for(string $status, bool $resolvedWithoutPickup): string
    {
        $key = $status === ReturnStatus::Received->value && $resolvedWithoutPickup ? ReturnTransitionReason::ResolvedWithoutPickup->value : $status;

        return (string) __('customer.returns.statuses.'.$key);
    }
}
