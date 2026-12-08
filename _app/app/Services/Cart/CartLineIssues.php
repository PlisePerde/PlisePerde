<?php

declare(strict_types=1);

namespace App\Services\Cart;

use App\Data\Pricing\ConfigurationError;
use App\Data\Pricing\PriceRequest;
use App\Enums\ConfigurationErrorCode;
use App\Exceptions\Pricing\InvalidConfigurationException;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Zone;
use App\Services\Pricing\ConfigurationValidator;

/**
 * Finds the cart lines whose configuration no longer holds (a size limit moved, an option was switched off, the product went
 * off sale, or the cart's region does not sell it) and says why, with a link back to the product page that carries the same choices
 * so the customer can fix it there (T-2.6.09, error-empty-states §4, BLG-10). Checkout does not go on while any line has an issue.
 */
final readonly class CartLineIssues
{
    public function __construct(private ConfigurationValidator $validator, private CartLineLinks $links, private CartLineSellability $sellability) {}

    /**
     * @return array<int, array{error: ConfigurationError, fixUrl: string|null}> keyed by cart item id
     */
    public function forCart(Cart $cart, string $locale): array
    {
        $issues = [];
        $zone = Zone::query()->find($cart->zone_id);

        foreach (CartItem::query()->where('cart_id', $cart->id)->orderBy('id')->get() as $item) {
            $document = $item->configuration;

            try {
                $configuration = $this->validator->validate(new PriceRequest($item->product_id, $item->variant_id, $item->width_mm, $item->height_mm, array_values(array_map(intval(...), $document['options'] ?? [])), $item->quantity));
            } catch (InvalidConfigurationException $exception) {
                $issues[$item->id] = ['error' => $exception->errors[0], 'fixUrl' => $item->parent_line_hash === null ? $this->links->configuration($item, $locale) : null];

                continue;
            }

            if ($zone instanceof Zone && ! $this->sellability->isSoldIn($configuration->product, $zone)) {
                $issues[$item->id] = ['error' => new ConfigurationError(ConfigurationErrorCode::NotSoldInRegion), 'fixUrl' => null];
            }
        }

        return $issues;
    }
}
