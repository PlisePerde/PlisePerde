<?php

declare(strict_types=1);

namespace App\Policies;

/**
 * The slug table reaches the panel only as short campaign links; content slugs are changed on their own records.
 */
final class SlugPolicy extends PermissionPolicy
{
    protected function subject(): string
    {
        return 'Slug';
    }
}
