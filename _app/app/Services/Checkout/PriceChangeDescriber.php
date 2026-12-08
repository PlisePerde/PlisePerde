<?php

declare(strict_types=1);

namespace App\Services\Checkout;

use App\Models\Cart;
use App\Models\Product;
use App\Models\Zone;
use App\Services\Localization\MoneyFormatter;
use App\Services\Pricing\PriceDisplay;

/**
 * Words the lines whose price changed between the cart and the order as the customer reads prices: name, the amount shown before and now.
 */
final readonly class PriceChangeDescriber
{
    public function __construct(
        private PriceDisplay $display,
        private MoneyFormatter $formatter,
    ) {}

    /**
     * @param  list<array{item_id: int, product_id: int, old_net_minor: int, new_net_minor: int, quantity: int, old_entered_minor?: int|null, new_entered_minor?: int|null}>  $changes
     * @return list<array{name: string, old: string, new: string}>
     */
    public function describe(array $changes, Cart $cart): array
    {
        $zone = $this->display->zone($cart);
        $locale = app()->getLocale();
        $rows = [];

        foreach ($changes as $change) {
            $product = Product::query()->withTranslationIn($locale)->find($change['product_id']);

            if (! $product instanceof Product) {
                continue;
            }

            $rows[] = [
                'name' => (string) ($product->translated('name', $locale) ?? $product->public_id),
                'old' => $this->shown($change['old_net_minor'], $change['old_entered_minor'] ?? null, $change['quantity'], $product, $zone, $locale),
                'new' => $this->shown($change['new_net_minor'], $change['new_entered_minor'] ?? null, $change['quantity'], $product, $zone, $locale),
            ];
        }

        return $rows;
    }

    private function shown(int $netMinor, ?int $enteredMinor, int $quantity, Product $product, ?Zone $zone, string $locale): string
    {
        return $this->formatter->format($this->display->money($this->display->shown($netMinor, $product, $zone, $enteredMinor, false) * $quantity, $zone), $locale);
    }
}
