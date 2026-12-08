<?php

declare(strict_types=1);

namespace App\Services\Production;

use App\Enums\ProductionJobStatus;
use App\Models\User;

/**
 * Cancelling a job whose cutting has begun throws goods cut to size away, so it needs the explicit
 * `cancel_order_after_production` permission (the same one OrderCancellationRules asks for the order).
 */
final class ProductionJobCancellation
{
    private const string PERMISSION = 'cancel_order_after_production';

    public function isAllowed(?ProductionJobStatus $current, User $actor): bool
    {
        return $current !== ProductionJobStatus::InProgress || $actor->can(self::PERMISSION);
    }
}
