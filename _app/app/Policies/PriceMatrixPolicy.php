<?php

declare(strict_types=1);

namespace App\Policies;

final class PriceMatrixPolicy extends PermissionPolicy
{
    protected function subject(): string
    {
        return 'PriceMatrix';
    }
}
