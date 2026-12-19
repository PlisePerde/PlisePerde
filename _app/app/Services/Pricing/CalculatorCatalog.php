<?php

declare(strict_types=1);

namespace App\Services\Pricing;

use App\Enums\PublicationStatus;
use App\Models\Product;
use App\Services\Cache\CacheVersions;
use App\Services\Cache\FailSoftCache;
use App\Services\Content\ModelShowcase;
use App\Settings\PricingSettings;
use Illuminate\Support\Facades\DB;

/**
 * What the price calculator offers (spec 104, ADR-0841): the model families of the models page (a root category with a line on the
 * price map; spare parts and sample sets are not models), each with its square-metre price and its published made-to-measure
 * products in catalogue order, every product with its own size range. Beside it, the worked examples of the calculator page: the
 * windows of `pricing.calculator_examples`, priced by WindowQuote with the first product of the first model.
 *
 * @phpstan-import-type Window from WindowQuote
 *
 * @phpstan-type CalculatorProduct array{id: int, slug: string, name: string, url: string, minWidthCm: int|null, maxWidthCm: int|null, minHeightCm: int|null, maxHeightCm: int|null}
 * @phpstan-type CalculatorModel array{key: string, name: string, url: string, price: string, products: list<CalculatorProduct>}
 * @phpstan-type Example array{widthCm: int, heightCm: int, window: Window}
 */
final readonly class CalculatorCatalog
{
    private const int CACHE_SECONDS = 86_400;

    private const int MM_PER_CM = 10;

    public function __construct(
        private ModelShowcase $showcase,
        private WindowQuote $window,
        private PricingSettings $settings,
        private PriceDisplay $display,
        private CacheVersions $versions,
        private FailSoftCache $cache,
    ) {}

    /**
     * @return list<CalculatorModel>
     */
    public function models(string $locale): array
    {
        /** @var list<CalculatorModel> */
        return $this->cache->remember($this->key($locale, 'models'), self::CACHE_SECONDS, fn (): array => $this->buildModels($locale));
    }

    /**
     * The model a product belongs to and the product itself, found by the product's slug in this language; null for a slug the
     * calculator does not offer.
     *
     * @return array{model: CalculatorModel, product: CalculatorProduct}|null
     */
    public function find(string $slug, string $locale): ?array
    {
        foreach ($this->models($locale) as $model) {
            foreach ($model['products'] as $product) {
                if ($product['slug'] === $slug) {
                    return ['model' => $model, 'product' => $product];
                }
            }
        }

        return null;
    }

    /**
     * The published product behind a calculator entry, or null when it left the catalogue since the list was cached.
     */
    public function product(int $id): ?Product
    {
        return Product::query()->where('status', PublicationStatus::Published->value)->find($id);
    }

    /**
     * The worked examples, priced with the first product of the first model; an example that product is not made at is left out.
     *
     * @return array{product: CalculatorProduct|null, rows: list<Example>}
     */
    public function examples(string $locale): array
    {
        $key = $this->key($locale, 'examples:'.implode(',', $this->settings->calculator_examples));

        /** @var array{product: CalculatorProduct|null, rows: list<Example>} */
        return $this->cache->remember($key, self::CACHE_SECONDS, fn (): array => $this->buildExamples($locale));
    }

    /**
     * @return list<CalculatorModel>
     */
    private function buildModels(string $locale): array
    {
        $families = $this->showcase->for($locale)['families'];
        $ids = [];

        foreach ($families as $family) {
            foreach ($family['products'] as $card) {
                $ids[] = (int) $card['productId'];
            }
        }

        $rows = DB::table('products')
            ->leftJoin('product_translations as t', static fn ($join) => $join->on('t.product_id', '=', 'products.id')->where('t.locale', $locale))
            ->whereIn('products.id', $ids)->whereNotNull('products.min_width_mm')
            ->get(['products.id', 'products.min_width_mm', 'products.max_width_mm', 'products.min_height_mm', 'products.max_height_mm', 't.short_name'])
            ->keyBy('id');
        $models = [];

        foreach ($families as $family) {
            $products = [];

            foreach ($family['products'] as $card) {
                $row = $rows->get((int) $card['productId']);

                if ($row === null) {
                    continue;
                }

                $url = (string) $card['url'];
                $products[] = [
                    'id' => (int) $card['productId'],
                    'slug' => basename(rtrim($url, '/')),
                    'name' => is_string($row->short_name) && $row->short_name !== '' ? $row->short_name : (string) $card['name'],
                    'url' => $url,
                    'minWidthCm' => $this->centimetres($row->min_width_mm),
                    'maxWidthCm' => $this->centimetres($row->max_width_mm),
                    'minHeightCm' => $this->centimetres($row->min_height_mm),
                    'maxHeightCm' => $this->centimetres($row->max_height_mm),
                ];
            }

            if ($products !== []) {
                $models[] = ['key' => $family['anchor'], 'name' => $family['name'], 'url' => $family['url'], 'price' => $family['price'], 'products' => $products];
            }
        }

        return $models;
    }

    /**
     * @return array{product: CalculatorProduct|null, rows: list<Example>}
     */
    private function buildExamples(string $locale): array
    {
        $entry = $this->models($locale)[0]['products'][0] ?? null;
        $product = $entry === null ? null : $this->product($entry['id']);

        if ($entry === null || ! $product instanceof Product) {
            return ['product' => null, 'rows' => []];
        }

        $rows = [];

        foreach ($this->settings->calculator_examples as $size) {
            if (preg_match('/^([1-9]\d{0,2})x([1-9]\d{0,2})$/D', trim((string) $size), $parts) !== 1) {
                continue;
            }

            $window = $this->window->price($product, (int) $parts[1] * self::MM_PER_CM, (int) $parts[2] * self::MM_PER_CM, null, 1, $locale);

            if ($window !== null) {
                $rows[] = ['widthCm' => (int) $parts[1], 'heightCm' => (int) $parts[2], 'window' => $window];
            }
        }

        return ['product' => $entry, 'rows' => $rows];
    }

    private function centimetres(mixed $millimetres): ?int
    {
        return $millimetres === null ? null : intdiv((int) $millimetres, self::MM_PER_CM);
    }

    private function key(string $locale, string $part): string
    {
        return implode(':', ['price-calculator', $this->versions->current(CacheVersions::PRICE), $this->versions->current(CacheVersions::MENU), $this->display->zone()->id ?? 0, $locale, $part]);
    }
}
