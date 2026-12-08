<?php

declare(strict_types=1);

namespace App\Policies;

/**
 * Campaign areas follow the standard permission matrix: the admin and the content editor manage them (roles-permissions.md `banner`).
 */
final class BannerPolicy extends PermissionPolicy
{
    protected function subject(): string
    {
        return 'Banner';
    }
}
