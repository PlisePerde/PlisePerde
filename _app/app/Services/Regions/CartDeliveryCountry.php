<?php

declare(strict_types=1);

namespace App\Services\Regions;

use App\Models\Cart;
use App\Settings\RegionSettings;
use Illuminate\Support\Facades\DB;

/**
 * The country a cart's goods go to: the visitor's chosen country when the cart's zone serves it, otherwise the zone's first country,
 * otherwise the shop's home country (BLG-09).
 */
final readonly class CartDeliveryCountry
{
    public function __construct(
        private RegionEstimator $estimator,
        private RegionSettings $settings,
    ) {}

    public function of(?Cart $cart): string
    {
        $countries = $cart instanceof Cart ? DB::table('zone_countries')->where('zone_id', $cart->zone_id)->orderBy('country_code')->pluck('country_code')->all() : [];
        $chosen = $this->estimator->chosenCountry();

        return $chosen !== null && in_array($chosen, $countries, true) ? $chosen : (string) ($countries[0] ?? $this->settings->default_country);
    }
}
