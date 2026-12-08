<?php

declare(strict_types=1);

namespace App\Policies;

final class SearchSynonymGroupPolicy extends PermissionPolicy
{
    protected function subject(): string
    {
        return 'SearchSynonymGroup';
    }
}
