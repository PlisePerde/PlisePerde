<?php

declare(strict_types=1);

namespace App\Policies;

/**
 * A coupon code follows the permissions of its promotion; the codes relation manager keeps its own visibility rule on top.
 */
final class PromotionCodePolicy extends PermissionPolicy
{
    protected function subject(): string
    {
        return 'Promotion';
    }
}
