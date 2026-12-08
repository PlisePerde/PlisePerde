<?php

declare(strict_types=1);

namespace App\Policies;

final class OptionRulePolicy extends PermissionPolicy
{
    protected function subject(): string
    {
        return 'Product';
    }
}
