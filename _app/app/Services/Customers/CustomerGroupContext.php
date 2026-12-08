<?php

declare(strict_types=1);

namespace App\Services\Customers;

use Illuminate\Support\Facades\DB;

/**
 * Which group prices apply to a signed-in member: their group when it is active, otherwise none. Guests and public outputs
 * (JSON-LD, feed, mirrors, page cache) never pass a member, so they always show the retail price (B2B-19, B2B-20).
 */
final class CustomerGroupContext
{
    public function groupIdForUser(?int $userId): ?int
    {
        if ($userId === null) {
            return null;
        }

        $groupId = DB::table('users as u')->join('customer_groups as g', 'g.id', '=', 'u.customer_group_id')->where('u.id', $userId)->where('g.is_active', true)->value('g.id');

        return $groupId === null ? null : (int) $groupId;
    }

    public function groupIdForCart(int $cartId): ?int
    {
        $userId = DB::table('carts')->where('id', $cartId)->value('user_id');

        return $this->groupIdForUser($userId === null ? null : (int) $userId);
    }
}
