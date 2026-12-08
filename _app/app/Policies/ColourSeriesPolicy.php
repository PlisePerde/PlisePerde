<?php

declare(strict_types=1);

namespace App\Policies;

/**
 * Colours and colour series follow the standard permission matrix: the admin and the content editor manage them (roles-permissions.md).
 */
final class ColourSeriesPolicy extends PermissionPolicy
{
    protected function subject(): string
    {
        return 'ColourSeries';
    }
}
