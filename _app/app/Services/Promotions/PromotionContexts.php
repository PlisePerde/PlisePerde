<?php

declare(strict_types=1);

namespace App\Services\Promotions;

use App\Data\Promotions\EligibilityContext;
use App\Services\Segments\BuyerKeys;
use Illuminate\Support\Facades\DB;

/**
 * Builds the buyer context of a promotion from what the server knows: the cart's zone, the signed-in member, the member's active
 * customer group, the door the order comes through and, at checkout, the keys of the contact the order is placed with (KMP-19). A dealer is also in the `b2b` channel (marketing.md, `promotion_eligibilities`).
 */
final readonly class PromotionContexts
{
    private const string DEALER_CHANNEL = 'b2b';

    public function __construct(private BuyerKeys $buyerKeys) {}

    public function for(int $zoneId, ?int $userId, string $orderSource, ?string $email = null, ?string $phone = null): EligibilityContext
    {
        $group = $userId === null ? null : DB::table('users')->join('customer_groups', 'customer_groups.id', '=', 'users.customer_group_id')
            ->where('users.id', $userId)->where('customer_groups.is_active', true)->first(['customer_groups.id', 'customer_groups.is_dealer_group']);

        return new EligibilityContext($zoneId, $userId, $group === null ? null : (int) $group->id, $group !== null && (bool) $group->is_dealer_group ? [$orderSource, self::DEALER_CHANNEL] : [$orderSource], array_values($this->buyerKeys->for($email, $phone)));
    }
}
