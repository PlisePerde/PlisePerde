<?php

declare(strict_types=1);

namespace App\Services\Content;

use App\Services\Cache\CacheVersions;
use App\Services\Cache\FailSoftCache;
use App\Services\Catalog\Listing\ListingCatalog;

/**
 * The varieties page's classification atlas (spec 106, ADR-0843): pleated blinds split along four axes, each variety a link to the
 * page that owns it. Fabric and light come from the model families (the models page), window shape from the system pages, mounting and
 * operation from the mounting pages, the place of use from the usage area groups. Nothing is typed into a text: a page published under
 * one of those kinds shows up here on its own, and an axis with no published page is left out.
 *
 * @phpstan-type Leaf array{name: string, url: string}
 * @phpstan-type LeafGroup array{key: string, name: string, leaves: list<Leaf>}
 * @phpstan-type Axis array{key: string, letter: string, name: string, question: string, count: int, leaves: list<Leaf>, groups: list<LeafGroup>, owner: Leaf|null}
 * @phpstan-type Atlas array{axes: list<Axis>, facts: array<string, string>}
 */
final readonly class VarietyAtlas
{
    private const int CACHE_SECONDS = 3_600;

    private const array LETTERS = ['A', 'B', 'C', 'D'];

    public function __construct(
        private ModelShowcase $showcase,
        private SystemPages $systems,
        private MountingPages $mountings,
        private UsageAreaPages $usageAreas,
        private CacheVersions $versions,
        private FailSoftCache $cache,
    ) {}

    /**
     * The atlas in a language, or null while no axis has a published variety.
     *
     * @return Atlas|null
     */
    public function for(string $locale, ?string $modelsUrl): ?array
    {
        /** @var Atlas|null */
        return $this->cache->remember($this->key($locale, $modelsUrl), self::CACHE_SECONDS, fn (): ?array => $this->build($locale, $modelsUrl));
    }

    /**
     * The counts a text may quote (`{system_count}`, `{mounting_method_count}`, `{usage_area_count}`), filled by LiveFacts.
     *
     * @return array<string, string>
     */
    public function facts(string $locale): array
    {
        return $this->for($locale, null)['facts'] ?? [];
    }

    /**
     * @return Atlas|null
     */
    private function build(string $locale, ?string $modelsUrl): ?array
    {
        $families = array_map(static fn (array $family): array => ['name' => $family['name'], 'url' => $family['url']], $this->showcase->for($locale)['families']);
        $systems = array_map(static fn (array $card): array => ['name' => $card['title'], 'url' => $card['path']], $this->systems->cards($locale));
        $mountings = array_map(static fn (array $link): array => ['name' => $link['name'], 'url' => $link['path']], $this->mountings->cards($locale));
        $groups = array_map(static fn (array $group): array => [
            'key' => $group['key'],
            'name' => (string) __('store.usage_areas.group_names.'.$group['key'], [], $locale),
            'leaves' => array_map(static fn (array $link): array => ['name' => $link['name'], 'url' => $link['path']], $group['links']),
        ], $this->usageAreas->catalogue($locale));
        $areaCount = array_sum(array_map(static fn (array $group): int => count($group['leaves']), $groups));

        $owner = static fn (?array $link): ?array => $link === null ? null : ['name' => (string) $link['name'], 'url' => (string) $link['url']];
        $systemHub = $this->systems->hubCrumb($locale);
        $mountingHub = $this->mountings->hubCrumb($locale);
        $usageHub = $this->usageAreas->hubCrumb($locale);

        $axes = array_values(array_filter([
            $this->axis('fabric', $locale, $families, [], $modelsUrl === null ? null : ['name' => (string) __('store.varieties_page.axes.fabric.owner', [], $locale), 'url' => $modelsUrl]),
            $this->axis('shape', $locale, $systems, [], $owner($systemHub)),
            $this->axis('mounting', $locale, $mountings, [], $owner($mountingHub)),
            $this->axis('usage', $locale, [], $groups, $owner($usageHub), $areaCount),
        ], static fn (?array $axis): bool => $axis !== null));

        if ($axes === []) {
            return null;
        }

        foreach ($axes as $index => $axis) {
            $axes[$index]['letter'] = self::LETTERS[$index];
        }

        return [
            'axes' => $axes,
            'facts' => array_map('strval', array_filter([
                '{system_count}' => count($systems),
                '{mounting_method_count}' => count($mountings),
                '{usage_area_count}' => $areaCount,
            ])),
        ];
    }

    /**
     * One axis with its varieties, or null when it has none; the letter is given once the empty axes are left out.
     *
     * @param  list<array{name: string, url: string}>  $leaves
     * @param  list<array{key: string, name: string, leaves: list<array{name: string, url: string}>}>  $groups
     * @param  array{name: string, url: string}|null  $owner
     * @return array{key: string, letter: string, name: string, question: string, count: int, leaves: list<array{name: string, url: string}>, groups: list<array{key: string, name: string, leaves: list<array{name: string, url: string}>}>, owner: array{name: string, url: string}|null}|null
     */
    private function axis(string $key, string $locale, array $leaves, array $groups, ?array $owner, ?int $count = null): ?array
    {
        $count ??= count($leaves);

        if ($count === 0) {
            return null;
        }

        return [
            'key' => $key,
            'letter' => '',
            'name' => (string) __('store.varieties_page.axes.'.$key.'.name', [], $locale),
            'question' => (string) __('store.varieties_page.axes.'.$key.'.question', [], $locale),
            'count' => $count,
            'leaves' => $leaves,
            'groups' => $groups,
            'owner' => $owner,
        ];
    }

    private function key(string $locale, ?string $modelsUrl): string
    {
        return implode(':', ['variety-atlas', $this->versions->current(CacheVersions::PAGE), $this->versions->current(CacheVersions::MENU), $this->versions->current(ListingCatalog::CACHE_GROUP), $locale, $modelsUrl === null ? '-' : md5($modelsUrl)]);
    }
}
