<?php

declare(strict_types=1);

namespace App\Policies;

final class OptionPolicy extends PermissionPolicy
{
    protected function subject(): string
    {
        return 'Option';
    }
}
