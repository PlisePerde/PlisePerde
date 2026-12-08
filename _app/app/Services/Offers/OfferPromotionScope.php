<?php

declare(strict_types=1);

namespace App\Services\Offers;

use App\Data\Promotions\CartBasis;
use App\Data\Promotions\CartLine;
use Illuminate\Support\Facades\DB;

/**
 * The extra condition of an offer-specific discount (KMP-43): the promotion that carries it reaches the offered product only while
 * a trigger product or category of the offer is in the cart too, and only while the offer itself is on. Everything else about it
 * (window, audience, combination, rounding, redemption) is the ordinary promotion machinery.
 */
final readonly class OfferPromotionScope
{
    /**
     * @param  CartBasis  $whole  the cart as the promotion sees it
     * @param  CartBasis  $targeted  the part the promotion's own targets leave
     */
    public function restrict(int $offerId, CartBasis $whole, CartBasis $targeted): CartBasis
    {
        $offer = DB::table('offers')->where('id', $offerId)->where('is_active', true)->first(['trigger_product_id', 'trigger_category_id', 'offer_product_id']);

        if ($offer === null) {
            return CartBasis::fromLines([]);
        }

        $triggered = array_filter($whole->lines, static fn (CartLine $line): bool => $line->productId !== (int) $offer->offer_product_id
            && (($offer->trigger_product_id !== null && $line->productId === (int) $offer->trigger_product_id)
                || ($offer->trigger_category_id !== null && in_array((int) $offer->trigger_category_id, $line->categoryIds, true))));

        return $triggered === [] ? CartBasis::fromLines([]) : $targeted;
    }
}
