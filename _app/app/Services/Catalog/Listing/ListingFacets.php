<?php

declare(strict_types=1);

namespace App\Services\Catalog\Listing;

use App\Services\Localization\TurkishText;
use Illuminate\Support\Facades\DB;

/**
 * The filter values a category offers: only options that products of the category really carry. Every value is a set of
 * option ids, so a "light" value (all options with one light transmission) filters exactly like a mechanism does.
 */
final readonly class ListingFacets
{
    public const string FEATURES = 'features';

    /** Matched against the colour ids of a product; every other facet is matched against its option ids. */
    public const string COLOUR = 'color';

    public function __construct(private TurkishText $text, private ListingParams $listingParams) {}

    /**
     * @param  list<ListingItem>  $items
     * @return array<string, list<array{value: string, label: string, hex: string|null, option_ids: list<int>, group_id?: int, group_label?: string, quick?: bool}>>
     */
    public function build(array $items, string $locale): array
    {
        $colours = $this->colourFamilies($items, $locale);
        $used = array_values(array_unique(array_merge(...array_map(static fn (ListingItem $item): array => $item->optionIds, $items) ?: [[]])));

        if ($used === []) {
            return $colours;
        }

        $rows = DB::table('options')
            ->join('option_groups', 'option_groups.id', '=', 'options.option_group_id')
            ->leftJoin('option_translations', static fn ($join) => $join->on('option_translations.option_id', '=', 'options.id')->where('option_translations.locale', $locale))
            ->whereIn('options.id', $used)
            ->where('options.is_active', true)
            ->orderBy('options.sort_order')->orderBy('options.id')
            ->leftJoin('option_group_translations', static fn ($join) => $join->on('option_group_translations.option_group_id', '=', 'option_groups.id')->where('option_group_translations.locale', $locale))
            ->get(['options.id', 'option_groups.id as group_id', 'option_groups.code_key as group_key', 'option_groups.is_feature_only', 'option_groups.is_quick_filter', 'option_groups.sort_order as group_sort', 'option_group_translations.name as group_name', 'options.light_transmission_key', 'options.colour_hex', 'option_translations.name']);

        $facets = [];

        foreach (config()->array('listing.facets') as $facet => $definition) {
            $groups = (array) ($definition['groups'] ?? []);

            foreach ($rows as $row) {
                $name = is_string($row->name) ? $row->name : null;

                if ($name === null || ! in_array($row->group_key, $groups, true)) {
                    continue;
                }

                $this->add($facets, (string) $facet, $this->text->slug($name, $locale), $name, $row->colour_hex, (int) $row->id);
            }
        }

        foreach ($rows as $row) {
            if (is_string($row->light_transmission_key)) {
                $this->add($facets, 'light', $this->listingParams->lightSlug($row->light_transmission_key, $locale), (string) trans('listing.light_labels.'.$row->light_transmission_key, [], $locale), null, (int) $row->id);
            }
        }

        // The groups that only describe a product share one filter; each keeps its own heading and narrows on its own (K-02).
        foreach ($rows->where('is_feature_only', 1)->sortBy(['group_sort', 'group_id']) as $row) {
            if (! is_string($row->name) || ! is_string($row->group_name)) {
                continue;
            }

            $value = $this->text->slug($row->group_name.' '.$row->name, $locale);
            $this->add($facets, self::FEATURES, $value, $row->name, null, (int) $row->id);

            if ($value !== '') {
                $facets[self::FEATURES][$value] += ['group_id' => (int) $row->group_id, 'group_label' => $row->group_name, 'quick' => (bool) $row->is_quick_filter];
            }
        }

        return $colours + array_map(array_values(...), $facets);
    }

    /**
     * One value per colour family the listed products are offered in (ADR-0753), read from the rows themselves. The ids
     * behind a value are colour ids.
     *
     * @param  list<ListingItem>  $items
     * @return array<string, list<array{value: string, label: string, hex: string|null, option_ids: list<int>}>>
     */
    private function colourFamilies(array $items, string $locale): array
    {
        $colours = [];

        foreach ($items as $item) {
            foreach ($item->colours as $colour) {
                $colours[$colour['id']] = $colour;
            }
        }

        usort($colours, static fn (array $a, array $b): int => [$a['sort'], $a['id']] <=> [$b['sort'], $b['id']]);
        $facets = [];

        foreach ($colours as $colour) {
            $label = (string) trans('wizard_choices.colour_families.'.$colour['family'], [], $locale);
            $this->add($facets, self::COLOUR, $this->text->slug($label, $locale), $label, $colour['hex'], $colour['id']);
        }

        return array_map(array_values(...), $facets);
    }

    /**
     * @param  array<string, array<string, array{value: string, label: string, hex: string|null, option_ids: list<int>}>>  $facets
     */
    private function add(array &$facets, string $facet, string $value, string $label, mixed $hex, int $optionId): void
    {
        if ($value === '') {
            return;
        }

        $facets[$facet][$value] ??= ['value' => $value, 'label' => $label, 'hex' => is_string($hex) ? $hex : null, 'option_ids' => []];
        $facets[$facet][$value]['option_ids'][] = $optionId;
    }
}
