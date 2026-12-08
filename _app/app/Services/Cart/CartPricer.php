<?php

declare(strict_types=1);

namespace App\Services\Cart;

use App\Data\Pricing\PriceBreakdown;
use App\Data\Pricing\PriceRequest;
use App\Data\Pricing\ValidConfiguration;
use App\Data\Regions\PriceQuote;
use App\Models\CartItem;
use App\Models\FxRate;
use App\Models\Zone;
use App\Services\Customers\CustomerGroupContext;
use App\Services\Pricing\ConfigurationValidator;
use App\Services\Pricing\PricingService;
use App\Services\Regions\PriceQuoter;
use App\Settings\RegionSettings;

/**
 * Prices one cart line from its stored choices with the server's own rules. Checkout and the cart page use this one
 * path, so a line is never priced two ways (MSF-06, FYT-13).
 */
final readonly class CartPricer
{
    public function __construct(
        private ConfigurationValidator $validator,
        private PricingService $pricing,
        private PriceQuoter $quoter,
        private RegionSettings $regions,
        private CustomerGroupContext $groups,
    ) {}

    /**
     * @return array{item: CartItem, config: ValidConfiguration, breakdown: PriceBreakdown, quote: PriceQuote, net: int, tax: int, discount: int}
     */
    public function price(CartItem $item, Zone $zone, ?FxRate $rate, ?bool $taxIncluded = null): array
    {
        $document = $item->configuration;
        $config = $this->validator->validate(new PriceRequest(
            $item->product_id,
            $item->variant_id,
            $item->width_mm,
            $item->height_mm,
            array_values(array_map(intval(...), $document['options'] ?? [])),
            $item->quantity,
        ));
        $breakdown = $this->pricing->price($config, $this->groups->groupIdForCart($item->cart_id), $taxIncluded);

        $quote = $this->quoter->quote($breakdown, $config->product, $zone, now(), $rate, $this->regions->fx_margin_basis_points);

        return ['item' => $item, 'config' => $config, 'breakdown' => $breakdown, 'quote' => $quote, 'net' => $quote->lineNetMinor, 'tax' => $quote->lineTaxMinor, 'discount' => 0];
    }
}
