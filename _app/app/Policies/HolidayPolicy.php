<?php

declare(strict_types=1);

namespace App\Policies;

/**
 * Work calendar rows follow the "Holiday" permissions of the role matrix (Admin full, Sales view, Workshop edit).
 */
final class HolidayPolicy extends PermissionPolicy
{
    protected function subject(): string
    {
        return 'Holiday';
    }
}
