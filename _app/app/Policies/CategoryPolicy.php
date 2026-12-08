<?php

declare(strict_types=1);

namespace App\Policies;

final class CategoryPolicy extends PermissionPolicy
{
    protected function subject(): string
    {
        return 'Category';
    }
}
