<?php

declare(strict_types=1);

namespace App\Livewire\Concerns;

use App\Models\Cart;
use App\Services\Customers\CustomerGroups;

/**
 * Tells the customer once that a change of their customer group priced the cart again (B2B-22).
 */
trait ShowsGroupChangeNotice
{
    public bool $groupChanged = false;

    private function takeGroupChangeNotice(?Cart $cart): void
    {
        if ($cart instanceof Cart && $cart->group_changed_at !== null) {
            $this->groupChanged = app(CustomerGroups::class)->takeChangeNotice($cart);
        }
    }
}
