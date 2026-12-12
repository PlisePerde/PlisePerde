<?php

declare(strict_types=1);

namespace App\Services\Store;

use App\Data\Pricing\ValidConfiguration;
use App\Enums\PricingStrategy;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\Pricing\PriceDisplay;
use App\Services\Pricing\StartingPrice;
use App\ValueObjects\Money;

/**
 * The reassurances a product page prints from the product's own data: the trust items (made to measure, the longest warranty term,
 * the withdrawal period, secure payment) and the price of one square metre of an area-priced blind. Nothing is typed into the page.
 */
final readonly class ProductAssurances
{
    public function __construct(private ProductPageExtras $extras, private StartingPrice $prices, private PriceDisplay $display) {}

    /**
     * @return list<array{icon: string, label: string, text: string}>
     */
    public function trustItems(Product $product, bool $madeToMeasure): array
    {
        $items = [
            ['icon' => 'lock-closed', 'label' => __('commerce.trust.secure_payment_label'), 'text' => __('commerce.trust.secure_payment_text')],
            ['icon' => 'building-storefront', 'label' => __('commerce.trust.own_production_label'), 'text' => __('commerce.trust.own_production_text')],
        ];

        if ($madeToMeasure) {
            $items[] = ['icon' => 'scissors', 'label' => __('commerce.trust.made_to_measure_label'), 'text' => __('commerce.trust.made_to_measure_text')];
        }

        $warranty = $this->warrantyItem($product);

        return $warranty === null ? $items : [...$items, $warranty];
    }

    /**
     * The warranty every part of the product has: the shortest term of its warranty records, in whole years when it is one.
     *
     * @return array{icon: string, label: string, text: string}|null
     */
    private function warrantyItem(Product $product): ?array
    {
        $terms = array_filter(array_column($this->extras->warrantyTerms($product), 'months'), static fn (int $months): bool => $months > 0);

        if ($terms === []) {
            return null;
        }

        $months = min($terms);
        $key = $months % 12 === 0 ? 'years' : 'months';
        $count = $key === 'years' ? intdiv($months, 12) : $months;

        return [
            'icon' => 'shield-check',
            'label' => trans_choice('product_assurance.warranty_'.$key.'_label', $count, [$key => $count]),
            'text' => trans_choice('product_assurance.warranty_'.$key.'_text', $count, [$key => $count]),
        ];
    }

    /**
     * The shown price of one square metre for an area-priced product that is not on sale (a sale price per square metre is not stored,
     * so the list price beside a struck-through one would disagree); null otherwise.
     */
    public function squareMetrePrice(Product $product, ?ProductVariant $variant): ?Money
    {
        if ($product->pricing_strategy !== PricingStrategy::Area) {
            return null;
        }

        $configuration = $this->prices->configuration($product, $variant);

        if (! $configuration instanceof ValidConfiguration) {
            return null;
        }

        $zone = $this->display->zone();

        return $this->display->money($this->display->shown($configuration->variant->base_price_minor, $product, $zone), $zone);
    }
}
