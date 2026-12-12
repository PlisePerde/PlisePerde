<?php

declare(strict_types=1);

namespace App\Services\Store\Comparison;

use App\Data\Media\ResponsiveImage;
use App\Services\Pricing\MemberStartingPrice;
use App\Services\Pricing\PriceDisplay;
use App\Services\Store\ProductLeadTime;
use App\Services\Store\ProductPageExtras;
use App\Services\Store\ProductText;
use App\ValueObjects\Money;

/**
 * One product as the quick view dialog shows it (spec 063): the same card price a list shows, the choices the product offers and
 * the short text, all in the language of the request. Null when the product cannot be shown.
 */
final readonly class ProductQuickView
{
    public function __construct(private ShownProducts $shown, private ProductPageExtras $extras, private ProductText $text, private MemberStartingPrice $memberPrices, private PriceDisplay $prices) {}

    /**
     * @return array{name: string, url: string, price: Money, compareAt: Money|null, image: ResponsiveImage|null, options: list<array{label: string, values: list<string>}>, notes: list<string>, summary: string|null}|null
     */
    public function for(string $publicId): ?array
    {
        $entry = $this->shown->find($this->shown->ids([$publicId], 1))[0] ?? null;

        if ($entry === null) {
            return null;
        }

        ['card' => $card, 'product' => $product] = $entry;
        $member = $this->memberPrices->for($product);
        $choices = $this->extras->choices($product);
        $leadDays = $product->type->requiresDimensions() ? (int) $product->production_lead_days : 0;
        $leadText = $leadDays > 0 ? app(ProductLeadTime::class)->text($product) : null;

        return [
            'name' => $card['name'],
            'url' => $card['url'],
            'price' => $member ?? $card['price'],
            'compareAt' => $member instanceof Money ? null : $card['compareAt'],
            'image' => $card['image'],
            'options' => array_map(static fn (int|string $label, array $values): array => ['label' => (string) $label, 'values' => $values], array_keys($choices), array_values($choices)),
            'notes' => array_values(array_filter([
                is_string($card['size'] ?? null) ? (string) __('seo.default_size', ['size' => $card['size']]) : null,
                $member instanceof Money ? (string) __('store.cart.dealer_price') : null,
                $this->prices->cardLabel($product->id),
                $leadText !== null ? trans_choice('product_compare.lead_time', $leadDays, ['count' => $leadText]) : null,
            ])),
            'summary' => $this->text->short($product, app()->getLocale()),
        ];
    }
}
