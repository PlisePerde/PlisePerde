<?php

declare(strict_types=1);

namespace App\Policies;

/**
 * Work calendar rows follow the "ProductionCapacity" permissions of the role matrix (Admin full, Sales view, Workshop edit).
 */
final class ProductionCapacityPolicy extends PermissionPolicy
{
    protected function subject(): string
    {
        return 'ProductionCapacity';
    }
}
