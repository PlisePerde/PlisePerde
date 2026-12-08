<?php

declare(strict_types=1);

namespace App\Policies;

/**
 * A dealer discount follows the permissions of its group; the relation manager would otherwise run open when no policy exists (RA-045).
 */
final class CustomerGroupDiscountPolicy extends PermissionPolicy
{
    protected function subject(): string
    {
        return 'CustomerGroup';
    }
}
