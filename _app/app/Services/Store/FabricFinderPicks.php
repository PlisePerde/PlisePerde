<?php

declare(strict_types=1);

namespace App\Services\Store;

use App\Data\Media\ResponsiveImage;
use App\Services\Catalog\Listing\ListingParams;
use App\Services\Content\HomeFabricFinder;
use App\Services\Content\MountingPages;

/**
 * Turns the stored fabric finder block into what the page and the markdown mirror show (spec 094). A pick takes its name, address
 * and picture from the category it points at; a category that is not published in the language drops its pick, a need left without
 * a pick drops, and fewer than the least number of needs drops the whole block. One rule, so the page and the mirror never disagree.
 * The block also carries the mounting hub for the choice card beside the finder.
 *
 * @phpstan-type FinderPick array{name: string, path: string, url: string, picture: ResponsiveImage|null, light_label: string|null, reason: string, facts: list<array{label: string, value: string}>}
 * @phpstan-type FinderNeed array{id: string, icon: string, title: string, text: string|null, popular: bool, picks: list<FinderPick>}
 * @phpstan-type FinderMounting array{name: string, summary: string|null, url: string, path: string}
 * @phpstan-type FinderResult array{title: string|null, intro: string|null, sample_url: string|null, initial: string, needs: list<FinderNeed>, mounting: FinderMounting|null}
 */
final readonly class FabricFinderPicks
{
    public function __construct(private StoreMenu $menu, private ListingParams $params, private MountingPages $mountings) {}

    /**
     * @param  array<string, mixed>  $block
     * @return FinderResult|null
     */
    public function resolve(array $block, string $locale): ?array
    {
        $stored = array_values(array_filter((array) ($block['needs'] ?? []), is_array(...)));
        $ids = [];

        foreach ($stored as $need) {
            foreach ((array) ($need['picks'] ?? []) as $pick) {
                if (is_array($pick) && is_string($pick['category_id'] ?? null)) {
                    $ids[] = $pick['category_id'];
                }
            }
        }

        $categories = $this->menu->byPublicIds(array_values(array_unique($ids)), $locale);
        $needs = [];

        foreach ($stored as $need) {
            $picks = $this->picks((array) ($need['picks'] ?? []), $categories, $locale);

            if ($picks !== []) {
                $needs[] = [
                    'id' => 'finder-need-'.(count($needs) + 1),
                    'icon' => (string) ($need['icon'] ?? HomeFabricFinder::ICONS[0]),
                    'title' => (string) ($need['title'] ?? ''),
                    'text' => isset($need['text']) ? (string) $need['text'] : null,
                    'popular' => ($need['popular'] ?? false) === true,
                    'picks' => $picks,
                ];
            }
        }

        if (count($needs) < HomeFabricFinder::MIN_NEEDS) {
            return null;
        }

        $popular = array_find($needs, static fn (array $need): bool => $need['popular']);

        return [
            'title' => isset($block['title']) ? (string) $block['title'] : null,
            'intro' => isset($block['intro']) ? (string) $block['intro'] : null,
            'sample_url' => isset($block['sample_url']) ? (string) $block['sample_url'] : null,
            'initial' => ($popular ?? $needs[0])['id'],
            'needs' => $needs,
            // The second choice card beside the finder (spec 094, sixth round): the mounting hub with its own summary.
            'mounting' => $this->mountings->hub($locale),
        ];
    }

    /**
     * @param  array<array-key, mixed>  $stored
     * @param  array<string, array{id: int, category: string, label: string, name: string, url: string, active: bool, image: string|null, picture: ResponsiveImage|null}>  $categories
     * @return list<FinderPick>
     */
    private function picks(array $stored, array $categories, string $locale): array
    {
        $picks = [];

        foreach ($stored as $pick) {
            $category = is_array($pick) && is_string($pick['category_id'] ?? null) ? ($categories[$pick['category_id']] ?? null) : null;

            if ($category === null) {
                continue;
            }

            $picks[] = [
                'name' => $category['name'],
                'path' => $category['url'],
                'url' => $this->address($category['url'], is_string($pick['light'] ?? null) ? $pick['light'] : null, $locale),
                'picture' => $category['picture'],
                'light_label' => $this->lightLabel(is_string($pick['light'] ?? null) ? $pick['light'] : null, $locale),
                'reason' => (string) ($pick['reason'] ?? ''),
                'facts' => $this->facts((array) ($pick['facts'] ?? [])),
            ];
        }

        return $picks;
    }

    private function lightLabel(?string $light, string $locale): ?string
    {
        return $light === null ? null : (string) trans('listing.light_labels.'.$light, [], $locale);
    }

    /**
     * @param  array<array-key, mixed>  $stored
     * @return list<array{label: string, value: string}>
     */
    private function facts(array $stored): array
    {
        $facts = [];

        foreach ($stored as $fact) {
            if (is_array($fact) && is_string($fact['label'] ?? null) && is_string($fact['value'] ?? null)) {
                $facts[] = ['label' => $fact['label'], 'value' => $fact['value']];
            }
        }

        return $facts;
    }

    /**
     * The category address; with a light class it carries the listing's own light filter, named and valued in the language.
     */
    private function address(string $path, ?string $light, string $locale): string
    {
        if ($light === null) {
            return $path;
        }

        return $path.'?'.http_build_query([$this->params->name('light', $locale) => $this->params->lightSlug($light, $locale)]);
    }
}
