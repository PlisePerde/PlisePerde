<?php

declare(strict_types=1);

namespace App\Services\Store\Comparison;

use App\Data\Media\ResponsiveImage;
use App\Models\Product;
use App\Services\Localization\MoneyFormatter;
use App\Services\Pricing\MemberStartingPrice;
use App\Services\Pricing\PriceDisplay;
use App\Services\Pricing\ProductAvailability;
use App\Services\Reviews\RatingAverage;
use App\Services\Store\NewArrivals;
use App\Services\Store\ProductBadgeTexts;
use App\Services\Store\ProductPageExtras;
use App\ValueObjects\Money;

/**
 * The products a visitor picked, side by side (spec 063): card data and specification rows read from the catalogue and the price
 * engine in the language of the request. A product that is not published, or has no address or price in the language, is left out.
 */
final readonly class ProductComparison
{
    private const string MISSING = '—';

    public function __construct(private ShownProducts $shown, private ProductPageExtras $extras, private ProductAvailability $availability, private MemberStartingPrice $memberPrices, private PriceDisplay $prices, private MoneyFormatter $money) {}

    /**
     * @param  array<array-key, mixed>  $publicIds  as the browser sent them
     * @return array{products: list<array{id: string, name: string, url: string, image: ResponsiveImage|null}>, rows: list<array{label: string, values: list<string>}>}
     */
    public function for(array $publicIds): array
    {
        $entries = $this->shown->find($this->shown->ids($publicIds, config()->integer('store.compare_limit')));
        $columns = array_map(fn (array $entry): array => $this->column($entry['card'], $entry['product']), $entries);

        return [
            'products' => array_map(static fn (array $entry): array => ['id' => $entry['card']['publicId'], 'name' => $entry['card']['name'], 'url' => $entry['card']['url'], 'image' => $entry['card']['image']], $entries),
            'rows' => $this->rows($columns),
        ];
    }

    /**
     * @param  array<string, mixed>  $card  a row of {@see NewArrivals::forProducts()}
     * @return array<string, string> row label => value of one product
     */
    private function column(array $card, Product $product): array
    {
        $locale = app()->getLocale();
        $rows = [
            (string) __('product_compare.rows.price') => $this->price($card, $product),
            (string) __('product_compare.rows.availability') => (string) __($this->availability->isInStock($product) ? 'product_compare.in_stock' : 'product_compare.out_of_stock'),
            (string) __('product_compare.rows.production') => $product->type->isWithdrawalExempt() ? app(ProductBadgeTexts::class)->madeToMeasure() : (string) __('product_compare.ready_made'),
        ];

        if ($card['ratingCount'] > 0) {
            $rows[(string) __('product_compare.rows.rating')] = RatingAverage::display($card['rating'], $locale).' ('.trans_choice('store.reviews.count', $card['ratingCount'], ['count' => $card['ratingCount']]).')';
        }

        if (is_string($card['sku'])) {
            $rows[(string) __('product_page.sku')] = $card['sku'];
        }

        return $rows + $this->extras->specifications($product);
    }

    /**
     * The starting price with what it belongs to: the default size and the VAT note; a group member reads their own price.
     *
     * @param  array<string, mixed>  $card
     */
    private function price(array $card, Product $product): string
    {
        $member = $this->memberPrices->for($product);
        $amount = $member ?? $card['price'];
        assert($amount instanceof Money);
        $locale = app()->getLocale();

        return implode(' · ', array_filter([
            $this->money->format($amount, $locale),
            $card['size'] ?? null,
            $member instanceof Money ? (string) __('store.cart.dealer_price') : null,
            $this->prices->cardLabel($product->id),
        ]));
    }

    /**
     * Every label any product has, in the order first seen; a product without it shows a dash.
     *
     * @param  list<array<string, string>>  $columns
     * @return list<array{label: string, values: list<string>}>
     */
    private function rows(array $columns): array
    {
        $labels = array_keys(array_merge([], ...$columns));

        return array_map(static fn (int|string $label): array => [
            'label' => (string) $label,
            'values' => array_map(static fn (array $column): string => $column[$label] ?? self::MISSING, $columns),
        ], $labels);
    }
}
