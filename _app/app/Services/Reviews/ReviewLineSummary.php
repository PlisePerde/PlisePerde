<?php

declare(strict_types=1);

namespace App\Services\Reviews;

use Illuminate\Support\Facades\DB;

/**
 * What the reviewer had chosen when ordering: fabric, colour, mechanism and the other options of the order line, as
 * "group: value" in the page's language (YRM-13). Sizes and prices are never part of it.
 */
final readonly class ReviewLineSummary
{
    /**
     * @param  list<int>  $orderItemIds
     * @return array<int, list<string>> order item id => choices in group order
     */
    public function for(array $orderItemIds, string $locale): array
    {
        if ($orderItemIds === []) {
            return [];
        }

        $chosen = [];

        foreach (DB::table('order_items as i')->leftJoin('product_variants as v', 'v.id', '=', 'i.variant_id')->whereIn('i.id', $orderItemIds)->get(['i.id', 'i.options_snapshot', 'v.fabric_option_id']) as $line) {
            $ids = array_column((array) json_decode((string) ($line->options_snapshot ?? '[]'), true), 'option_id');

            if ($line->fabric_option_id !== null) {
                array_unshift($ids, $line->fabric_option_id);
            }

            $chosen[(int) $line->id] = array_values(array_unique(array_map(intval(...), $ids)));
        }

        $labels = $this->labels(array_values(array_unique(array_merge([], ...array_values($chosen)))), $locale);
        $summaries = [];

        foreach ($chosen as $lineId => $optionIds) {
            $found = array_intersect_key($labels, array_flip($optionIds));
            $summaries[$lineId] = array_values($found);
        }

        return $summaries;
    }

    /**
     * @param  list<int>  $optionIds
     * @return array<int, string> option id => "group: value", ordered by the group
     */
    private function labels(array $optionIds, string $locale): array
    {
        if ($optionIds === []) {
            return [];
        }

        return DB::table('options as o')
            ->join('option_groups as g', 'g.id', '=', 'o.option_group_id')
            ->join('option_translations as t', static fn ($join) => $join->on('t.option_id', '=', 'o.id')->where('t.locale', $locale))
            ->join('option_group_translations as gt', static fn ($join) => $join->on('gt.option_group_id', '=', 'g.id')->where('gt.locale', $locale))
            ->whereIn('o.id', $optionIds)
            ->orderBy('g.sort_order')->orderBy('g.id')->orderBy('o.id')
            ->get(['o.id', 'gt.name as group_name', 't.name'])
            ->mapWithKeys(static fn (object $row): array => [(int) $row->id => $row->group_name.': '.$row->name])->all();
    }
}
