<?php

declare(strict_types=1);

namespace App\Policies;

/**
 * A dealer price follows the permissions of its group; the relation manager would otherwise run open when no policy exists (RA-045).
 */
final class CustomerGroupPricePolicy extends PermissionPolicy
{
    protected function subject(): string
    {
        return 'CustomerGroup';
    }
}
