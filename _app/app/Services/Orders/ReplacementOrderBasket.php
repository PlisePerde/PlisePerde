<?php

declare(strict_types=1);

namespace App\Services\Orders;

use App\Data\Pricing\PriceRequest;
use App\Exceptions\Pricing\InvalidConfigurationException;
use App\Models\Cart;
use App\Services\Cart\CartService;
use App\Services\Pricing\ConfigurationValidator;
use Illuminate\Support\Facades\DB;

/**
 * The cart of a replacement order staff place for a return or a warranty case: it goes through the same configuration checks,
 * prices and cart service as the storefront cart.
 */
final readonly class ReplacementOrderBasket
{
    public function __construct(private ConfigurationValidator $validator, private CartService $carts) {}

    /**
     * Every line is checked first, so one invalid line stops everything before the cart exists.
     *
     * @param  list<array{product_id: int, variant_id: int, width_mm: ?int, height_mm: ?int, option_ids: list<int>, quantity: int}>  $lines
     *
     * @throws InvalidConfigurationException
     */
    public function open(array $lines, string $locale, ?int $zoneId = null): Cart
    {
        $configurations = [];

        foreach ($lines as $line) {
            $configurations[] = $this->validator->validate(new PriceRequest($line['product_id'], $line['variant_id'], $line['width_mm'], $line['height_mm'], $line['option_ids'], $line['quantity']));
        }

        // One transaction, so a failure on a later line leaves no half-filled cart behind.
        return DB::transaction(function () use ($locale, $zoneId, $configurations): Cart {
            ['cart' => $cart, 'token' => $token] = $this->carts->startGuestCart($locale, $zoneId);

            foreach ($configurations as $configuration) {
                $this->carts->add($cart, $configuration, null, $token);
            }

            return $cart->refresh();
        });
    }
}
