<?php

declare(strict_types=1);

namespace App\Services\Pricing;

use App\Enums\PublicationStatus;
use App\Models\Category;
use App\Models\Slug;
use App\Services\Cache\CacheVersions;
use App\Services\Cache\FailSoftCache;
use App\Services\Catalog\Listing\ListingItem;
use App\Services\Routing\ContentUrl;
use App\Settings\PricingSettings;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * The price map of the prices page (spec 087, ADR-0826): every made-to-measure product priced at one size, side by side. Products of a
 * category that give the same price at two probe sizes share one line, named and linked by the category; a product that prices apart
 * from its category gets a line of its own. Every figure comes from PriceCalculatorQuote, the one pricing path (FYT-01), so the map never
 * shows another amount than the product page; the cache keys carry the price version, so a price change shows at once.
 *
 * @phpstan-type Line array{key: string, name: string, group: string|null, url: string, count: int, productId: int}
 * @phpstan-type Rung array{key: string, name: string, group: string|null, url: string, count: int, minor: int|null, squareMetreMinor: int|null, share: int, aboveMinor: int|null}
 */
final readonly class PriceAtlas
{
    /** One square metre at the size step: the price of a square metre whatever the flat area setting says. */
    private const int SQUARE_METRE_SIDE_CM = 100;

    /** A size above the flat area: with the square metre it tells two pricing rules apart. */
    private const array PROBE_ABOVE_FLAT_CM = [100, 200];

    private const int CACHE_SECONDS = 86_400;

    public function __construct(private PriceCalculatorQuote $quotes, private PriceDisplay $display, private PricingSettings $settings, private CacheVersions $versions, private FailSoftCache $cache, private ContentUrl $urls) {}

    /**
     * The lines of the map in catalogue order.
     *
     * @return list<Line>
     */
    public function lines(string $locale): array
    {
        /** @var list<Line> */
        return $this->cache->remember($this->key($locale, 'lines'), self::CACHE_SECONDS, fn (): array => $this->buildLines($locale));
    }

    /**
     * The lines priced at one size, cheapest first; a line that is not made at this size comes last without a price.
     *
     * @return list<Rung>
     */
    public function ladder(int $widthCm, int $heightCm, string $locale): array
    {
        /** @var list<Rung> */
        return $this->cache->remember($this->key($locale, 'ladder:'.$widthCm.'x'.$heightCm), self::CACHE_SECONDS, fn (): array => $this->buildLadder($widthCm, $heightCm, $locale));
    }

    /**
     * The ready-made sizes in the order the settings list them; the first one is where the map opens. A value that is not "width x height"
     * in whole centimetres is skipped.
     *
     * @return list<array{width: int, height: int}>
     */
    public function presets(): array
    {
        $sizes = [];

        foreach ($this->settings->atlas_sizes as $value) {
            if (preg_match('/^([1-9]\d{0,2})x([1-9]\d{0,2})$/D', trim((string) $value), $match) === 1) {
                $sizes[] = ['width' => (int) $match[1], 'height' => (int) $match[2]];
            }
        }

        return $sizes;
    }

    /**
     * The price list table: one square metre, then every ready-made size above the flat area, from the smallest area up.
     *
     * @return array{sizes: list<array{width: int, height: int}>, rows: list<array{key: string, name: string, group: string|null, url: string, count: int, productId: int, prices: list<int|null>}>}
     */
    public function table(string $locale): array
    {
        $sizes = $this->presets();
        usort($sizes, static fn (array $a, array $b): int => [$a['width'] * $a['height'], $a['width']] <=> [$b['width'] * $b['height'], $b['width']]);
        // A size inside the flat area costs what the square metre costs: its column would repeat the first one, so it is left out.
        $flat = $this->flatAreaCm2();
        $sizes = [['width' => self::SQUARE_METRE_SIDE_CM, 'height' => self::SQUARE_METRE_SIDE_CM], ...array_values(array_filter($sizes, fn (array $size): bool => $this->billed($size['width']) * $this->billed($size['height']) > $flat))];
        $columns = array_map(fn (array $size): array => $this->pricesAt($size['width'], $size['height'], $locale), $sizes);
        $rows = [];

        foreach ($this->lines($locale) as $line) {
            $rows[] = ['key' => $line['key'], 'name' => $line['name'], 'group' => $line['group'], 'url' => $line['url'], 'count' => $line['count'], 'productId' => $line['productId'], 'prices' => array_map(static fn (array $column): ?int => $column[$line['key']] ?? null, $columns)];
        }

        usort($rows, static fn (array $a, array $b): int => ($a['prices'][0] ?? PHP_INT_MAX) <=> ($b['prices'][0] ?? PHP_INT_MAX));

        return ['sizes' => $sizes, 'rows' => $rows];
    }

    /**
     * The figures the page text quotes ({price_from}, {price_m2_low}, {price_m2_high}): the lowest price of any size and the range of a
     * square metre. Null while nothing can be priced.
     *
     * @return array{fromMinor: int, squareMetreLowMinor: int, squareMetreHighMinor: int}|null
     */
    public function facts(string $locale): ?array
    {
        $squareMetre = array_values(array_filter($this->pricesAt(self::SQUARE_METRE_SIDE_CM, self::SQUARE_METRE_SIDE_CM, $locale), static fn (?int $minor): bool => $minor !== null));

        if ($squareMetre === []) {
            return null;
        }

        // Up to the flat area every size costs the square metre price, so the cheapest square metre is the lowest price there is.
        return ['fromMinor' => min($squareMetre), 'squareMetreLowMinor' => min($squareMetre), 'squareMetreHighMinor' => max($squareMetre)];
    }

    /**
     * The smallest and largest size any line is made in, in centimetres: the bounds of the size fields and of the drawing.
     *
     * @return array{minWidth: int, maxWidth: int, minHeight: int, maxHeight: int}
     */
    public function limits(string $locale): array
    {
        /** @var array{minWidth: int, maxWidth: int, minHeight: int, maxHeight: int} */
        return $this->cache->remember($this->key($locale, 'limits'), self::CACHE_SECONDS, function () use ($locale): array {
            $items = $this->madeToMeasure($locale);
            $centimetres = static fn (array $values, callable $pick, int $fallback): int => $values === [] ? $fallback : (int) ceil($pick($values) / 10);
            $minWidths = array_values(array_filter(array_map(static fn (ListingItem $item): ?int => $item->minWidthMm, $items)));
            $maxWidths = array_values(array_filter(array_map(static fn (ListingItem $item): ?int => $item->maxWidthMm, $items)));
            $minHeights = array_values(array_filter(array_map(static fn (ListingItem $item): ?int => $item->minHeightMm, $items)));
            $maxHeights = array_values(array_filter(array_map(static fn (ListingItem $item): ?int => $item->maxHeightMm, $items)));

            return [
                'minWidth' => max(1, $centimetres($minWidths, 'min', 1)),
                'maxWidth' => (int) floor(($maxWidths === [] ? 0 : max($maxWidths)) / 10) ?: self::SQUARE_METRE_SIDE_CM,
                'minHeight' => max(1, $centimetres($minHeights, 'min', 1)),
                'maxHeight' => (int) floor(($maxHeights === [] ? 0 : max($maxHeights)) / 10) ?: self::SQUARE_METRE_SIDE_CM,
            ];
        });
    }

    /**
     * When a price of a published product last changed: the start of its newest price history entry up to now.
     */
    public function updatedAt(): ?CarbonImmutable
    {
        $latest = DB::table('price_history as h')
            ->join('products as p', 'p.id', '=', 'h.product_id')
            ->where('p.status', PublicationStatus::Published->value)
            ->where('h.effective_from', '<=', now())
            ->max('h.effective_from');

        return is_string($latest) ? CarbonImmutable::parse($latest, 'UTC') : null;
    }

    /**
     * The size a length is billed at, rounded up to the size step, in centimetres (90 for 87 at a 10 cm step).
     */
    public function billed(int $lengthCm): int
    {
        $step = max(1, $this->settings->size_step_mm);

        return intdiv((int) (ceil($lengthCm * 10 / $step) * $step), 10);
    }

    /**
     * The flat price area in square centimetres: the curve of the drawing.
     */
    public function flatAreaCm2(): int
    {
        return intdiv($this->settings->flat_price_area_mm2, 100);
    }

    /**
     * @return list<Rung>
     */
    private function buildLadder(int $widthCm, int $heightCm, string $locale): array
    {
        $prices = $this->pricesAt($widthCm, $heightCm, $locale);
        $squareMetre = $this->pricesAt(self::SQUARE_METRE_SIDE_CM, self::SQUARE_METRE_SIDE_CM, $locale);
        $priced = array_values(array_filter($prices, static fn (?int $minor): bool => $minor !== null));
        $highest = $priced === [] ? 0 : max($priced);
        $lowest = $priced === [] ? 0 : min($priced);
        $rungs = [];

        foreach ($this->lines($locale) as $line) {
            $minor = $prices[$line['key']] ?? null;
            $rungs[] = [
                'key' => $line['key'], 'name' => $line['name'], 'group' => $line['group'], 'url' => $line['url'], 'count' => $line['count'], 'minor' => $minor,
                'squareMetreMinor' => $squareMetre[$line['key']] ?? null,
                'share' => $minor === null || $highest === 0 ? 0 : max(1, intdiv($minor * 100, $highest)),
                'aboveMinor' => $minor === null || $minor === $lowest ? null : $minor - $lowest,
            ];
        }

        usort($rungs, static fn (array $a, array $b): int => [$a['minor'] === null, $a['minor'] ?? 0] <=> [$b['minor'] === null, $b['minor'] ?? 0]);

        return $rungs;
    }

    /**
     * The shown price of every line at one size, keyed by line; null where the line is not made at this size.
     *
     * @return array<string, int|null>
     */
    private function pricesAt(int $widthCm, int $heightCm, string $locale): array
    {
        /** @var array<string, int|null> */
        return $this->cache->remember($this->key($locale, 'prices:'.$widthCm.'x'.$heightCm), self::CACHE_SECONDS, function () use ($widthCm, $heightCm, $locale): array {
            $prices = [];

            foreach ($this->lines($locale) as $line) {
                $prices[$line['key']] = $this->quotes->quote($line['productId'], $widthCm, $heightCm)['shownMinor'] ?? null;
            }

            return $prices;
        });
    }

    /**
     * @return list<Line>
     */
    private function buildLines(string $locale): array
    {
        $items = $this->madeToMeasure($locale);
        $primary = DB::table('category_product')->where('is_primary', true)->whereIn('product_id', array_map(static fn (ListingItem $item): int => $item->productId, $items))->pluck('category_id', 'product_id');
        $categories = $this->categories($locale);
        $groups = [];

        foreach ($items as $item) {
            $categoryId = (int) ($primary[$item->productId] ?? 0);
            $signature = implode(':', array_map(fn (array $size): string => (string) ($this->quotes->quote($item->productId, $size[0], $size[1])['shownMinor'] ?? '-'), [[self::SQUARE_METRE_SIDE_CM, self::SQUARE_METRE_SIDE_CM], self::PROBE_ABOVE_FLAT_CM]));
            $groups[$categoryId][$signature][] = $item;
        }

        $lines = [];

        foreach ($groups as $categoryId => $signatures) {
            $category = $categories[$categoryId] ?? null;

            foreach ($signatures as $members) {
                $first = $members[0];
                // A whole category priced alike is named and linked by the category; a product that prices apart stands for itself.
                $byCategory = $category !== null && count($signatures) === 1;
                $lines[] = [
                    'key' => $byCategory ? 'c'.$categoryId : 'p'.$first->productId,
                    'name' => $byCategory ? $category['name'] : $first->name,
                    'group' => $byCategory ? null : $category['name'] ?? null,
                    'url' => $byCategory ? $category['url'] : $first->url,
                    'count' => count($members),
                    'productId' => $first->productId,
                ];
            }
        }

        return $lines;
    }

    /**
     * @return array<int, array{name: string, url: string}>
     */
    private function categories(string $locale): array
    {
        $categories = Category::query()->withTranslationIn($locale)->where('status', PublicationStatus::Published)->get();
        $slugs = Slug::query()->whereIn('category_id', $categories->modelKeys())->where('locale', $locale)->pluck('slug', 'category_id');
        $named = [];

        foreach ($categories as $category) {
            $slug = $slugs->get($category->id);

            if (is_string($slug) && $category->hasTranslation($locale)) {
                $named[$category->id] = ['name' => (string) $category->translated('name', $locale), 'url' => $this->urls->path($slug, $locale)];
            }
        }

        return $named;
    }

    /**
     * @return list<ListingItem>
     */
    private function madeToMeasure(string $locale): array
    {
        return $this->quotes->products($locale);
    }

    private function key(string $locale, string $part): string
    {
        return 'price-atlas:'.$this->versions->current(CacheVersions::PRICE).':'.($this->display->zone()->id ?? 0).':'.$locale.':'.$part;
    }
}
