<?php

declare(strict_types=1);

namespace App\Services\Cart;

use App\Services\Regions\CountryZones;
use App\Services\Regions\ZoneCurrency;
use Illuminate\Support\Facades\DB;

/**
 * Remembers on the cart the exchange rate its lines were last priced with, so a newer one at checkout asks for the new total to be
 * confirmed (BLG-19). Callers hold the cart root and call it after their change, which may have moved the cart to another zone.
 */
final readonly class CartRateMemory
{
    public function __construct(private CountryZones $zones, private ZoneCurrency $currency) {}

    public function remember(int $cartId): void
    {
        $zone = $this->zones->byId((int) DB::table('carts')->where('id', $cartId)->value('zone_id'));

        DB::table('carts')->where('id', $cartId)->update(['fx_rate_id' => $this->currency->rateOf($zone)?->id]);
    }
}
