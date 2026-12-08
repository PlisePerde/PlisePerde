<?php

declare(strict_types=1);

namespace App\Policies;

/**
 * A price table cell follows the permissions of its table; the cells relation manager keeps its own read-only rule on top (RB-012).
 */
final class PriceMatrixCellPolicy extends PermissionPolicy
{
    protected function subject(): string
    {
        return 'PriceMatrix';
    }
}
