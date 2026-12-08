<?php

declare(strict_types=1);

namespace App\Policies;

/**
 * Frequently asked questions follow the standard permission matrix: the admin and the content editor manage them (roles-permissions.md `faq`).
 */
final class FaqPolicy extends PermissionPolicy
{
    protected function subject(): string
    {
        return 'Faq';
    }
}
