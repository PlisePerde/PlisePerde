<?php

declare(strict_types=1);

namespace App\Services\Catalog\Listing;

/**
 * Filter groups that can change the list (LST-22, spec 096). A group with nothing picked whose every value covers every listed
 * product narrows nothing: picking any value leaves the same list, so the panel does not draw it. Feature groups are judged one
 * heading at a time, since each narrows on its own (K-02). A picked value always keeps its group.
 */
final readonly class NarrowingFacets
{
    /**
     * @param  array<string, list<array{value: string, label: string, hex: string|null, selected: bool, count: int, disabled: bool, group_id?: int, group_label?: string, quick?: bool}>>  $facets
     * @return array<string, list<array{value: string, label: string, hex: string|null, selected: bool, count: int, disabled: bool, group_id?: int, group_label?: string, quick?: bool}>>
     */
    public function filter(array $facets, int $total): array
    {
        $kept = [];

        foreach ($facets as $facet => $values) {
            if ($facet === ListingFacets::FEATURES) {
                $groups = [];

                foreach ($values as $value) {
                    $groups[$value['group_id'] ?? 0][] = $value;
                }

                $narrowing = array_merge(...array_values(array_filter($groups, fn (array $group): bool => $this->narrows($group, $total))) ?: [[]]);

                if ($narrowing !== []) {
                    $kept[$facet] = $narrowing;
                }

                continue;
            }

            if ($this->narrows($values, $total)) {
                $kept[$facet] = $values;
            }
        }

        return $kept;
    }

    /**
     * @param  list<array{selected: bool, count: int}>  $values
     */
    private function narrows(array $values, int $total): bool
    {
        return array_any($values, static fn (array $value): bool => $value['selected'] || $value['count'] !== $total);
    }
}
