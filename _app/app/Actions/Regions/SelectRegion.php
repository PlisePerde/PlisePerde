<?php

declare(strict_types=1);

namespace App\Actions\Regions;

use App\Enums\CartStatus;
use App\Models\Cart;
use App\Models\Zone;
use App\Services\Cart\CartService;
use App\Services\Cart\CurrentCart;
use App\Services\Regions\CountryZones;
use Illuminate\Support\Facades\Cookie;

/**
 * The visitor picks a region in the selector (BLG-07): the choice goes into the mandatory `region` cookie, and an open cart moves to
 * that zone, so every line is priced again in its currency, VAT mode and rate when the cart is read next (BLG-09).
 */
final readonly class SelectRegion
{
    public function __construct(private CountryZones $countryZones, private CurrentCart $carts, private CartService $prices) {}

    /**
     * @param  Cart|null  $cart  the cart to move; the visitor's own open cart when omitted
     * @return bool false when the country belongs to no active zone and nothing changed
     */
    public function handle(string $countryCode, ?Cart $cart = null): bool
    {
        $zone = $this->countryZones->activeZoneOf($countryCode);

        if (! $zone instanceof Zone) {
            return false;
        }

        Cookie::queue(Cookie::make(config()->string('regions.cookie'), $countryCode, config()->integer('regions.cookie_minutes'), '/', null, null, true, false, 'lax'));

        $cart ??= $this->carts->find();

        if ($cart instanceof Cart && $cart->status === CartStatus::Active && (int) $cart->getAttribute('zone_id') !== $zone->id) {
            $this->prices->moveToZone($cart, $zone);
        }

        return true;
    }
}
