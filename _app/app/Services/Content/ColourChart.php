<?php

declare(strict_types=1);

namespace App\Services\Content;

use App\Models\ColourTranslation;
use App\Services\Cache\CacheVersions;
use App\Services\Cache\FailSoftCache;
use App\Services\Catalog\Colours\ColourLuminance;
use App\Services\Catalog\Colours\ProductColours;
use App\Services\Catalog\Listing\ListingCatalog;
use App\Services\Catalog\OfferedGroupOptions;
use Illuminate\Support\Str;

/**
 * The colours page's colour chart (spec 107, ADR-0845): every fabric colour a published made-to-measure blind is sold in, grouped by
 * tone, each with the model families that carry it and the product to open in each; under it the profile colours. Nothing is typed by
 * hand: a colour is named on its record, its tone comes from its colour family, and a family without a coloured product drops out.
 *
 * @phpstan-type Cell array{name: string, url: string}
 * @phpstan-type Shade array{number: string, anchor: string, name: string, hex: string, dark: bool, cells: list<Cell|null>, count: int}
 * @phpstan-type Tone array{key: string, name: string, shades: list<Shade>}
 * @phpstan-type Chart array{tones: list<Tone>, columns: list<array{name: string, url: string}>, profiles: list<array{name: string, hex: string}>, shadeCount: int, productCount: int, facts: array<string, string>}
 */
final readonly class ColourChart
{
    private const int CACHE_SECONDS = 3_600;

    private const string PROFILE_GROUP = 'profile_colour';

    /** The tone a colour family belongs to; the order of the tones is the order of this list. */
    private const array TONES = [
        'white' => 'light', 'cream' => 'light', 'beige' => 'light',
        'grey' => 'grey', 'black' => 'grey',
        'brown' => 'earth',
        'yellow' => 'vivid', 'orange' => 'vivid', 'red' => 'vivid', 'pink' => 'vivid', 'purple' => 'vivid', 'blue' => 'vivid', 'green' => 'vivid',
        'patterned' => 'patterned',
    ];

    public function __construct(
        private ModelShowcase $showcase,
        private ProductColours $colours,
        private OfferedGroupOptions $options,
        private CacheVersions $versions,
        private FailSoftCache $cache,
    ) {}

    /**
     * The chart in a language, or null while no published product has a colour.
     *
     * @return Chart|null
     */
    public function for(string $locale): ?array
    {
        /** @var Chart|null */
        return $this->cache->remember($this->key($locale), self::CACHE_SECONDS, fn (): ?array => $this->build($locale));
    }

    /**
     * The counts a text may quote (`{colour_count}`, `{colour_tone_count}`), filled by LiveFacts.
     *
     * @return array<string, string>
     */
    public function facts(string $locale): array
    {
        return $this->for($locale)['facts'] ?? [];
    }

    /**
     * @return Chart|null
     */
    private function build(string $locale): ?array
    {
        $families = $this->showcase->for($locale)['families'];
        $ids = array_map(intval(...), array_merge([], ...array_map(static fn (array $family): array => array_column($family['products'], 'productId'), $families)));
        $offered = $this->colours->listed($ids, $locale);
        $names = ColourTranslation::query()->where('locale', $locale)->pluck('name', 'colour_id');

        $columns = [];
        $records = [];
        $cells = [];

        foreach ($families as $family) {
            $column = null;

            foreach ($family['products'] as $card) {
                foreach ($offered[(int) $card['productId']] ?? [] as $colour) {
                    $column ??= count($columns);
                    $records[$colour['id']] ??= $colour;
                    $cells[$colour['id']][$column] ??= ['name' => (string) $card['name'], 'url' => (string) $card['url']];
                }
            }

            if ($column !== null) {
                $columns[] = ['name' => $family['name'], 'url' => $family['url']];
            }
        }

        if ($records === []) {
            return null;
        }

        $byTone = [];

        foreach ($records as $id => $colour) {
            $name = (string) $names->get($id, '');
            $row = $cells[$id];
            $byTone[self::TONES[$colour['family']] ?? 'patterned'][] = [
                'luminance' => ColourLuminance::of($colour['hex']),
                'anchor' => Str::slug($name) !== '' ? Str::slug($name) : 'colour-'.$id,
                'name' => $name,
                'hex' => $colour['hex'],
                'dark' => ColourLuminance::isDark($colour['hex']),
                'cells' => array_map(static fn (int $column): ?array => $row[$column] ?? null, array_keys($columns)),
                'count' => count($row),
            ];
        }

        $tones = [];
        $number = 0;

        foreach (array_unique(self::TONES) as $tone) {
            if (! isset($byTone[$tone])) {
                continue;
            }

            // Lightest first, so the deck runs from white to black inside every tone.
            usort($byTone[$tone], static fn (array $a, array $b): int => $b['luminance'] <=> $a['luminance']);
            $shades = array_map(static function (array $shade) use (&$number): array {
                unset($shade['luminance']);

                return ['number' => sprintf('%02d', ++$number)] + $shade;
            }, $byTone[$tone]);
            $tones[] = ['key' => $tone, 'name' => (string) __('store.colours_page.tones.'.$tone, [], $locale), 'shades' => $shades];
        }

        $profiles = array_values(array_filter($this->options->of($ids, self::PROFILE_GROUP, $locale), static fn (array $option): bool => $option['hex'] !== null));

        return [
            'tones' => $tones,
            'columns' => $columns,
            'profiles' => array_map(static fn (array $option): array => ['name' => $option['name'], 'hex' => (string) $option['hex']], $profiles),
            'shadeCount' => count($records),
            'productCount' => count(array_filter($offered)),
            'facts' => [
                '{colour_count}' => (string) count($records),
                '{colour_tone_count}' => (string) count($tones),
                '{colour_model_count}' => (string) count($columns),
            ],
        ];
    }

    private function key(string $locale): string
    {
        return implode(':', ['colour-chart', $this->versions->current(CacheVersions::PAGE), $this->versions->current(CacheVersions::MENU), $this->versions->current(ListingCatalog::CACHE_GROUP), $locale]);
    }
}
