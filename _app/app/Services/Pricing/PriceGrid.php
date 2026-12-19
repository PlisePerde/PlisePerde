<?php

declare(strict_types=1);

namespace App\Services\Pricing;

use App\Data\Pricing\PriceRequest;
use App\Exceptions\Pricing\InvalidConfigurationException;
use App\Models\Product;
use App\Models\Zone;
use App\Services\Cache\CacheVersions;
use App\Services\Cache\FailSoftCache;
use App\Services\Content\LiveFacts;
use App\Services\Localization\MoneyFormatter;
use App\Settings\PricingSettings;
use LogicException;

/**
 * The width × height price grid of the prices page (spec 103, ADR-0840): the most affordable line of the price list priced at every
 * width and height of the `pricing.grid_widths_cm` and `pricing.grid_heights_cm` settings, through the same path as the price map's
 * quote, so a visitor reads the price of a common window without typing it. Each cell carries the shown price, the price with VAT
 * while the zone shows prices without it, and whether its size still costs the flat price (which draws the flat-price rule as a
 * shape on the grid).
 *
 * @phpstan-type Cell array{price: string, gross: string|null, flat: bool, area: string}
 * @phpstan-type Grid array{product: string, url: string, widths: list<int>, heights: list<int>, cells: array<int, array<int, Cell|null>>, flatArea: string, withGross: bool}
 */
final readonly class PriceGrid
{
    private const int CACHE_SECONDS = 86_400;

    private const int MM_PER_CM = 10;

    public function __construct(
        private PriceAtlas $atlas,
        private StartingPrice $starting,
        private ConfigurationValidator $validator,
        private PricingService $pricing,
        private ShownPriceResolver $shown,
        private PriceDisplay $display,
        private MoneyFormatter $money,
        private LiveFacts $facts,
        private BillableSizeResolver $billable,
        private PricingSettings $settings,
        private CacheVersions $versions,
        private FailSoftCache $cache,
    ) {}

    /**
     * The grid, or null while there is no line to price or no width and height it is made at.
     *
     * @return Grid|null
     */
    public function for(string $locale): ?array
    {
        $widths = $this->lengths($this->settings->grid_widths_cm);
        $heights = $this->lengths($this->settings->grid_heights_cm);
        $zone = $this->display->zone();
        $key = implode(':', ['price-grid', $this->versions->current(CacheVersions::PRICE), $zone->id ?? 0, $locale, implode(',', $widths), implode(',', $heights)]);

        /** @var Grid|null */
        return $this->cache->remember($key, self::CACHE_SECONDS, fn (): ?array => $this->build($widths, $heights, $zone, $locale));
    }

    /**
     * @param  list<int>  $widths
     * @param  list<int>  $heights
     * @return Grid|null
     */
    private function build(array $widths, array $heights, ?Zone $zone, string $locale): ?array
    {
        $line = $this->atlas->table($locale)['rows'][0] ?? null;
        $product = $line === null ? null : Product::query()->find($line['productId']);

        if ($line === null || ! $product instanceof Product || $widths === [] || $heights === []) {
            return null;
        }

        // The price with VAT beside the shown one only while the zone shows prices without it and knows its VAT.
        $withGross = ! $this->display->includesTax($zone, $product) && $this->display->taxOf(100, $product, $zone) !== null;
        $cells = [];

        foreach ($heights as $height) {
            foreach ($widths as $width) {
                $cells[$height][$width] = $this->cell($product, $width, $height, $withGross, $zone, $locale);
            }
        }

        // A width or a height the line is not made at would only print empty cells: its column or row is left out.
        $heights = array_values(array_filter($heights, static fn (int $height): bool => array_filter($cells[$height]) !== []));
        $widths = array_values(array_filter($widths, static fn (int $width): bool => array_filter(array_column($cells, $width)) !== []));

        if ($widths === [] || $heights === []) {
            return null;
        }

        return ['product' => $line['name'], 'url' => $line['url'], 'widths' => $widths, 'heights' => $heights, 'cells' => $cells, 'flatArea' => $this->facts->squareMetres($this->billable->flatArea(), $locale), 'withGross' => $withGross];
    }

    /**
     * One size priced as the price map prices it: the product's default choices, rounded up to the size step.
     *
     * @return array{price: string, gross: string|null, flat: bool, area: string}|null
     */
    private function cell(Product $product, int $widthCm, int $heightCm, bool $withGross, ?Zone $zone, string $locale): ?array
    {
        $defaults = $this->starting->configuration($product);

        if ($defaults === null) {
            return null;
        }

        try {
            $breakdown = $this->pricing->price($this->validator->validate(new PriceRequest($product->id, $defaults->variant->id, $widthCm * self::MM_PER_CM, $heightCm * self::MM_PER_CM, $defaults->optionIds(), 1)));
        } catch (InvalidConfigurationException|LogicException) {
            return null;
        }

        $area = $this->billable->roundUp($widthCm * self::MM_PER_CM) * $this->billable->roundUp($heightCm * self::MM_PER_CM);
        $format = fn (int $minor): string => $this->money->format($this->display->money($minor, $zone), $locale);

        return [
            'price' => $format($this->shown->forBreakdown($product, $breakdown, $zone)->priceMinor),
            'gross' => $withGross ? $format($this->display->gross($breakdown->unitNetMinor, $product, $zone, $breakdown->enteredUnitMinor)) : null,
            'flat' => $area <= $this->billable->flatArea(),
            'area' => $this->facts->squareMetres($area, $locale, keepZeros: true),
        ];
    }

    /**
     * The whole positive centimetres of a setting, once each, in its order.
     *
     * @param  array<mixed>  $values
     * @return list<int>
     */
    private function lengths(array $values): array
    {
        return array_values(array_unique(array_filter(array_map(static fn (mixed $value): int => is_numeric($value) ? (int) $value : 0, $values), static fn (int $length): bool => $length > 0)));
    }
}
