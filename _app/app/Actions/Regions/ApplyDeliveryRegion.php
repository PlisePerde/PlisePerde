<?php

declare(strict_types=1);

namespace App\Actions\Regions;

use App\Models\Cart;
use App\Models\Zone;
use App\Services\Cart\CartService;
use App\Services\Regions\DeliveryZones;
use Illuminate\Support\Facades\DB;

/**
 * Settles the cart's zone from the delivery country chosen at checkout (BLG-09). The estimate made earlier (cookie, saved address, CDN
 * country) never overrules the address: when the country belongs to another zone the cart moves there and prices, currency, VAT mode
 * and shipping follow.
 */
final readonly class ApplyDeliveryRegion
{
    public function __construct(private SelectRegion $select, private DeliveryZones $zones, private CartService $prices) {}

    /**
     * @return string|null the currency the cart is now priced in, or null when the cart already sat in the country's zone (nothing changed)
     */
    public function handle(Cart $cart, string $countryCode): ?string
    {
        $userId = $cart->getAttribute('user_id');
        $zone = $this->zones->forBuyer($countryCode, $userId === null ? null : (int) $userId);

        if (! $zone instanceof Zone || (int) $cart->getAttribute('zone_id') === $zone->id) {
            return null;
        }

        // The region choice is remembered for browsing only when the shop sells there; a closed region only moves this cart.
        if (! $this->select->handle($countryCode, $cart)) {
            $this->prices->moveToZone($cart, $zone);
        }

        $cart->refresh();

        return (string) DB::table('zones')->where('id', $zone->id)->value('currency_code');
    }
}
