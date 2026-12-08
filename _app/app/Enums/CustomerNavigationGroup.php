<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Sidebar groups of the customer panel (docs/06-panels/customer-panel.md §4); the account overview stays outside any group.
 */
enum CustomerNavigationGroup: string implements HasLabel
{
    case Shopping = 'shopping';
    case Support = 'support';
    case Profile = 'profile';

    public function getLabel(): string
    {
        return (string) __('customer.nav.'.$this->value);
    }
}
