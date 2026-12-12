<?php

declare(strict_types=1);

namespace App\Services\Checkout;

use App\Data\Pricing\PriceRequest;
use App\Data\Pricing\ValidConfiguration;
use App\Exceptions\Pricing\InvalidConfigurationException;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Services\Cart\CartLineIssues;
use App\Services\Inventory\StockAvailability;
use App\Services\Pricing\ConfigurationValidator;
use App\Services\Routing\StorePages;

/**
 * Names every cart line that stopped the order and how to fix it (ERR-14): a line that no longer holds (size limits, options,
 * product off sale) with its reason and the product page carrying the same choices, and a line whose materials are short.
 */
final readonly class CheckoutLineProblems
{
    public function __construct(private CartLineIssues $issues, private ConfigurationValidator $validator, private StockAvailability $stock, private StorePages $pages) {}

    /**
     * @return list<array{name: string, message: string, url: string}>
     */
    public function for(Cart $cart, string $locale): array
    {
        $invalid = $this->issues->forCart($cart, $locale);
        $problems = [];

        $items = CartItem::query()->where('cart_id', $cart->id)->orderBy('id')->get();
        $products = Product::query()->withTranslationIn($locale)->whereKey($items->pluck('product_id')->unique()->all())->get()->keyBy('id');

        foreach ($items as $item) {
            $product = $products->get($item->product_id);
            $name = (string) ($product?->translated('name', $locale) ?? '');
            $issue = $invalid[$item->id] ?? null;

            if ($issue !== null) {
                $problems[] = ['name' => $name, 'message' => (string) __('store.configuration.'.$issue['error']->code->value, $issue['error']->parameters), 'url' => $issue['fixUrl'] ?? $this->pages->url('cart')];
            } elseif (! $this->isSellable($item)) {
                $problems[] = ['name' => $name, 'message' => $this->shortageMessage($item), 'url' => $this->pages->url('cart')];
            }
        }

        return $problems;
    }

    private function isSellable(CartItem $item): bool
    {
        $configuration = $this->configurationFor($item, $item->quantity);

        return ! $configuration instanceof ValidConfiguration || $this->stock->isSellable($configuration);
    }

    /**
     * The shortage reason with how many units of the same line the free stock still covers, so the customer can lower the quantity.
     */
    private function shortageMessage(CartItem $item): string
    {
        $single = $this->configurationFor($item, 1);
        $left = $single instanceof ValidConfiguration ? $this->stock->sellableTimes($single) : null;
        $message = (string) __('store.checkout.out_of_stock');

        return $left === null ? $message : $message.' '.__('store.checkout.stock_left', ['count' => $left]);
    }

    private function configurationFor(CartItem $item, int $quantity): ?ValidConfiguration
    {
        try {
            return $this->validator->validate(new PriceRequest($item->product_id, $item->variant_id, $item->width_mm, $item->height_mm, array_values(array_map(intval(...), $item->configuration['options'] ?? [])), $quantity));
        } catch (InvalidConfigurationException) {
            return null;
        }
    }
}
