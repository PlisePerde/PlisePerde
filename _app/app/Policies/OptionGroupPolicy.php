<?php

declare(strict_types=1);

namespace App\Policies;

final class OptionGroupPolicy extends PermissionPolicy
{
    protected function subject(): string
    {
        return 'OptionGroup';
    }
}
