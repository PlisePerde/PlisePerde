<?php

declare(strict_types=1);

namespace App\Policies;

final class ProductOptionPolicy extends PermissionPolicy
{
    protected function subject(): string
    {
        return 'Product';
    }
}
