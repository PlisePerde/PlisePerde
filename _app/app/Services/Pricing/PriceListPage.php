<?php

declare(strict_types=1);

namespace App\Services\Pricing;

use App\Models\Product;
use App\Models\Zone;
use App\Services\Localization\MoneyFormatter;
use App\Services\Localization\ShopClock;
use App\Services\Localization\SizeFormatter;
use App\Services\Seo\Schema\PlainAmount;
use App\Settings\GeneralSettings;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\HtmlString;

/**
 * What the prices page shows around its price map (spec 087, ADR-0826): the one-sentence answer with the live figures, the price list
 * table, the day prices last changed and the offer catalogue of the structured data. The page, its mirror and its JSON-LD read this one
 * shape, so they cannot tell different prices.
 *
 * @phpstan-type Offer array{name: string, url: string, minor: int, taxIncluded: bool}
 * @phpstan-type View array{intro: string|null, caption: string, columns: array<string, string>, numeric: list<string>, rows: list<array<string, mixed>>, plainRows: list<array{name: string, url: string, prices: list<string>}>, sizes: list<string>, updated: array{date: string, iso: string}|null, taxLabel: string|null, offers: list<Offer>, currency: string}
 */
final readonly class PriceListPage
{
    public function __construct(private PriceAtlas $atlas, private PriceDisplay $display, private MoneyFormatter $formatter, private SizeFormatter $sizes, private ShopClock $clock, private PlainAmount $amounts, private GeneralSettings $general) {}

    /**
     * @return View
     */
    public function for(string $locale): array
    {
        $zone = $this->display->zone();
        $money = fn (?int $minor): string => $minor === null ? '' : $this->formatter->format($this->display->money($minor, $zone), $locale);
        $table = $this->atlas->table($locale);
        $sizes = array_map(fn (array $size): string => $this->sizes->centimetreSize($size['width'] * 10, $size['height'] * 10, $locale), $table['sizes']);
        $columns = ['model' => (string) __('store.price_map.list_model', [], $locale)];

        foreach ($sizes as $index => $label) {
            // The first column is the square metre (PriceAtlas::table): it says so, since it is also the price of every smaller size.
            $columns['s'.$index] = $index === 0 ? (string) __('store.price_map.list_square_metre', ['size' => $label], $locale) : $label;
        }

        $rows = [];
        $plainRows = [];

        foreach ($table['rows'] as $row) {
            $prices = array_map($money, $row['prices']);
            $rows[] = ['model' => new HtmlString(Blade::render('<x-store.link :href="$url">{{ $name }}</x-store.link>', ['url' => $row['url'], 'name' => $row['name']])), ...array_combine(array_map(static fn (int $index): string => 's'.$index, array_keys($prices)), $prices), '_attributes' => ['data-price-line' => $row['key']]];
            $plainRows[] = ['name' => $row['name'], 'url' => $row['url'], 'prices' => $prices];
        }

        $facts = $this->atlas->facts($locale);
        $updated = $this->atlas->updatedAt();

        return [
            'intro' => $facts === null ? null : (string) __('store.price_map.intro', ['from' => $money($facts['fromMinor']), 'low' => $money($facts['squareMetreLowMinor']), 'high' => $money($facts['squareMetreHighMinor'])], $locale),
            'caption' => (string) __('store.price_map.list_caption', [], $locale),
            'columns' => $columns,
            'numeric' => array_values(array_filter(array_keys($columns), static fn (string $key): bool => $key !== 'model')),
            'rows' => $rows,
            'plainRows' => $plainRows,
            'sizes' => $sizes,
            'updated' => $updated === null ? null : ['date' => $this->clock->displayDate($updated, $locale), 'iso' => $updated->toIso8601String()],
            'taxLabel' => $this->display->cardLabel(),
            // The square metre column is the first one of the table (PriceAtlas::table).
            'offers' => array_values(array_filter(array_map(fn (array $row): ?array => $row['prices'][0] === null ? null : ['name' => $row['name'], 'url' => rtrim($this->general->site_url, '/').$row['url'], 'minor' => $row['prices'][0], 'taxIncluded' => $this->taxIncluded($row['productId'], $zone)], $table['rows']))),
            'currency' => $this->display->currencyCode($zone),
        ];
    }

    /**
     * Whether a line's price carries VAT, asked of its own product as its product page asks it (a product may show its price without VAT).
     */
    private function taxIncluded(int $productId, ?Zone $zone): bool
    {
        $product = Product::query()->find($productId);

        return $product instanceof Product && $this->display->includesTax($zone, $product) && $this->display->taxOf(100, $product, $zone) !== null;
    }

    /**
     * The offer catalogue of the page as structured data: every line's price of one square metre (`UnitPriceSpecification`, unit MTK).
     *
     * @param  View  $view
     * @return array<string, mixed>|null
     */
    public function offerCatalog(array $view, string $url, string $name): ?array
    {
        if ($view['offers'] === []) {
            return null;
        }

        return [
            '@type' => 'OfferCatalog',
            '@id' => $url.'#price-list',
            'name' => $name,
            'numberOfItems' => count($view['offers']),
            'itemListElement' => array_map(fn (array $offer): array => [
                '@type' => 'Offer',
                'name' => $offer['name'],
                'url' => $offer['url'],
                'price' => $this->amounts->of($offer['minor'], $view['currency']),
                'priceCurrency' => $view['currency'],
                'priceSpecification' => [
                    '@type' => 'UnitPriceSpecification',
                    'price' => $this->amounts->of($offer['minor'], $view['currency']),
                    'priceCurrency' => $view['currency'],
                    'valueAddedTaxIncluded' => $offer['taxIncluded'],
                    'referenceQuantity' => ['@type' => 'QuantitativeValue', 'value' => 1, 'unitCode' => 'MTK'],
                ],
            ], $view['offers']),
        ];
    }
}
