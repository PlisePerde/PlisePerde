<?php

declare(strict_types=1);

namespace App\Policies;

final class ProductOptionGroupPolicy extends PermissionPolicy
{
    protected function subject(): string
    {
        return 'Product';
    }
}
