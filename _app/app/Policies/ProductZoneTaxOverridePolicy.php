<?php

declare(strict_types=1);

namespace App\Policies;

final class ProductZoneTaxOverridePolicy extends PermissionPolicy
{
    protected function subject(): string
    {
        return 'Product';
    }
}
