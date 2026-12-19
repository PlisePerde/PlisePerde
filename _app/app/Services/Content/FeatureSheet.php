<?php

declare(strict_types=1);

namespace App\Services\Content;

use App\Enums\PublicationStatus;
use App\Models\Product;
use App\Services\Cache\CacheVersions;
use App\Services\Cache\FailSoftCache;
use App\Services\Catalog\Listing\ListingCatalog;
use App\Services\Catalog\OfferedGroupOptions;
use App\Services\Localization\ShopClock;
use App\Services\Localization\SizeFormatter;
use App\Services\Pricing\BillableSizeResolver;
use App\Services\Store\SamplePage;
use App\Settings\ProductionSettings;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Support\Facades\DB;

/**
 * The features page's technical sheet (spec 105, ADR-0842): the blind part by part, every value read from the published
 * made-to-measure products and their options, never typed into a text. A part shows a row only when the catalogue has the value:
 * a warranty term is the shortest one any product gives that component ("at least"), the cord row is drawn only when no product
 * hangs a cord outside, and light or wet-area claims are left out because most products carry no fabric option to back them.
 *
 * @phpstan-type SheetRow array{label: string, value: string}
 * @phpstan-type SheetLink array{name: string, url: string}
 * @phpstan-type Swatch array{name: string, hex: string}
 * @phpstan-type SheetPart array{key: string, number: string, name: string, role: string, rows: list<SheetRow>, swatches: list<Swatch>, links: list<SheetLink>, tags: list<string>, note: string|null}
 * @phpstan-type ServiceFact array{key: string, value: string, label: string, note: string}
 * @phpstan-type Sheet array{parts: list<SheetPart>, service: list<ServiceFact>, updated: array{date: string, iso: string}|null, facts: array<string, string>}
 */
final readonly class FeatureSheet
{
    private const int CACHE_SECONDS = 3_600;

    private const string PROFILE_GROUP = 'profile_colour';

    private const string MOUNTING_GROUP = 'mounting';

    private const string HOOK_MOUNTING = 'hook';

    public function __construct(
        private ModelShowcase $showcase,
        private SizeFormatter $sizes,
        private BillableSizeResolver $billable,
        private ShopClock $clock,
        private SamplePage $samples,
        private ProductionSettings $production,
        private CacheVersions $versions,
        private FailSoftCache $cache,
        private OfferedGroupOptions $options,
    ) {}

    /**
     * The sheet in a language, or null when no made-to-measure product is published.
     *
     * @return Sheet|null
     */
    public function for(string $locale): ?array
    {
        /** @var Sheet|null */
        return $this->cache->remember($this->key($locale), self::CACHE_SECONDS, fn (): ?array => $this->build($locale));
    }

    /**
     * The live values a text may quote (`{largest_size}`, `{lead_time}` …), filled by LiveFacts; empty without a catalogue.
     *
     * @return array<string, string>
     */
    public function facts(string $locale): array
    {
        return $this->for($locale)['facts'] ?? [];
    }

    /**
     * @return Sheet|null
     */
    private function build(string $locale): ?array
    {
        $products = Product::query()
            ->where('status', PublicationStatus::Published->value)
            ->where('type', 'made_to_measure')
            ->get(['id', 'max_width_mm', 'max_height_mm', 'tolerance_mm', 'production_lead_days', 'production_lead_days_min', 'has_cords', 'updated_at']);

        if ($products->isEmpty()) {
            return null;
        }

        $ids = array_values(array_map(static fn (Product $product): int => $product->id, $products->all()));
        $families = $this->showcase->for($locale)['families'];
        $profiles = $this->options->of($ids, self::PROFILE_GROUP, $locale);
        $mountings = $this->options->of($ids, self::MOUNTING_GROUP, $locale);
        $warranty = $this->warrantyMonths($ids);
        $colourCount = DB::table('product_colours')->whereIn('product_id', $ids)->distinct()->count('colour_id');
        $largest = $this->sizes->centimetreSize((int) $products->max('max_width_mm'), (int) $products->max('max_height_mm'), $locale);
        $toleranceMm = $products->max('tolerance_mm');
        $tolerance = $toleranceMm === null ? null : (string) __('store.features_page.millimetres', ['value' => (int) $toleranceMm], $locale);
        $leadLow = (int) $products->min(static fn (Product $product): int => (int) ($product->production_lead_days_min ?? $product->production_lead_days));
        $leadHigh = (int) $products->max('production_lead_days');
        $leadTime = $leadHigh === 0 ? null : trans_choice('store.features_page.days', $leadHigh, ['count' => $leadLow === $leadHigh || $leadLow === 0 ? (string) $leadHigh : $leadLow.'–'.$leadHigh], $locale);
        $cordless = $products->every(static fn (Product $product): bool => ! $product->has_cords);
        $months = fn (string $component): ?string => isset($warranty[$component]) ? trans_choice('store.features_page.months', $warranty[$component], ['count' => $warranty[$component]], $locale) : null;
        $text = static fn (string $key): string => (string) __('store.features_page.'.$key, [], $locale);
        $updated = $products->max('updated_at');

        $parts = [
            $this->part('profile', $locale, [
                $text('rows.profile_colours') => count($profiles) === 0 ? null : (string) count($profiles),
                $text('rows.profile_warranty') => $months('profile'),
            ], swatches: array_map(static fn (array $option): array => ['name' => $option['name'], 'hex' => $option['hex']], array_values(array_filter($profiles, static fn (array $option): bool => $option['hex'] !== null)))),
            $this->part('fabric', $locale, [
                $text('rows.models') => $families === [] ? null : (string) count($families),
                $text('rows.fabric_colours') => $colourCount === 0 ? null : (string) $colourCount,
                $text('rows.fabric_warranty') => $months('fabric'),
            ], links: array_map(static fn (array $family): array => ['name' => $family['name'], 'url' => $family['url']], $families)),
            $this->part('cords', $locale, [
                $text('rows.cords') => $cordless ? $text('values.no_hanging_cord') : null,
                $text('rows.mechanism_warranty') => $months('mechanism'),
            ]),
            $this->part('mounting', $locale, [
                $text('rows.mounting_types') => count($mountings) === 0 ? null : (string) count($mountings),
            ], tags: array_column($mountings, 'name'), note: in_array(self::HOOK_MOUNTING, array_column($mountings, 'key'), true) ? $text('hook_note') : null),
            $this->part('size', $locale, [
                $text('rows.largest') => $largest,
                $text('rows.tolerance') => $tolerance,
                $text('rows.size_step') => $this->sizes->centimetres($this->billable->roundUp(1), $locale),
            ]),
        ];

        $cutoff = $this->production->daily_cutoff_time;
        $service = array_values(array_filter([
            $leadTime === null ? null : ['key' => 'lead', 'value' => $leadTime, 'label' => $text('service.lead'), 'note' => $text('service.lead_note')],
            $cutoff === null || $cutoff === '' ? null : ['key' => 'cutoff', 'value' => (string) $cutoff, 'label' => $text('service.cutoff'), 'note' => $text('service.cutoff_note')],
            $this->samples->url($locale) === null ? null : ['key' => 'sample', 'value' => $text('values.free'), 'label' => $text('service.sample'), 'note' => $text('service.sample_note')],
        ]));

        return [
            'parts' => $this->numbered(array_values(array_filter($parts, static fn (array $part): bool => $part['rows'] !== []))),
            'service' => $service,
            'updated' => $updated instanceof DateTimeInterface ? ['date' => $this->clock->displayDate(CarbonImmutable::instance($updated), $locale), 'iso' => CarbonImmutable::instance($updated)->toIso8601String()] : null,
            'facts' => array_filter([
                '{largest_size}' => $largest,
                '{lead_time}' => $leadTime,
                '{tolerance}' => $tolerance,
                '{mounting_count}' => (string) count($mountings),
                '{profile_colour_count}' => (string) count($profiles),
                '{model_count}' => (string) count($families),
            ], static fn (?string $value): bool => $value !== null && $value !== '0'),
        ];
    }

    /**
     * @param  array<string, string|null>  $rows  label => value; a row without a value is left out
     * @param  list<Swatch>  $swatches
     * @param  list<SheetLink>  $links
     * @param  list<string>  $tags  names without a page of their own
     * @return SheetPart
     */
    private function part(string $key, string $locale, array $rows, array $swatches = [], array $links = [], array $tags = [], ?string $note = null): array
    {
        $filled = array_filter($rows, static fn (?string $value): bool => $value !== null && $value !== '');

        return [
            'key' => $key,
            'number' => '',
            'name' => (string) __('store.features_page.parts.'.$key.'.name', [], $locale),
            'role' => (string) __('store.features_page.parts.'.$key.'.role', [], $locale),
            'rows' => array_map(static fn (string $label, string $value): array => ['label' => $label, 'value' => $value], array_keys($filled), array_values($filled)),
            'swatches' => $swatches,
            'links' => $links,
            'tags' => $tags,
            'note' => $note,
        ];
    }

    /**
     * The parts left after the empty ones went, numbered in order (01, 02 …): the drawing carries the same numbers.
     *
     * @param  list<SheetPart>  $parts
     * @return list<SheetPart>
     */
    private function numbered(array $parts): array
    {
        return array_map(static fn (array $part, int $index): array => ['number' => sprintf('%02d', $index + 1)] + $part, $parts, array_keys($parts));
    }

    /**
     * The shortest active warranty term of each component over the products: what every product gives at least.
     *
     * @param  list<int>  $productIds
     * @return array<string, int>
     */
    private function warrantyMonths(array $productIds): array
    {
        /** @var array<string, int> */
        return DB::table('warranty_policies')
            ->whereIn('product_id', $productIds)
            ->where('is_active', true)
            ->groupBy('component_key')
            ->selectRaw('component_key, min(warranty_months) as months')
            ->pluck('months', 'component_key')
            ->map(static fn (mixed $months): int => (int) $months)
            ->all();
    }

    private function key(string $locale): string
    {
        return implode(':', ['feature-sheet', $this->versions->current(ListingCatalog::CACHE_GROUP), $this->versions->current(CacheVersions::PRICE), $this->versions->current(CacheVersions::MENU), $locale]);
    }
}
