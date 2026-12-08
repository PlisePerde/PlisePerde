<?php

declare(strict_types=1);

namespace App\Policies;

final class RedirectPolicy extends PermissionPolicy
{
    protected function subject(): string
    {
        return 'Redirect';
    }
}
