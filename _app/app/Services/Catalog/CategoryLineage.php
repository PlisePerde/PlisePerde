<?php

declare(strict_types=1);

namespace App\Services\Catalog;

use Illuminate\Support\Facades\DB;

/**
 * The categories above a set of categories, for rules a parent category passes down to its subcategories. The tree is typed in by
 * staff and stays small, so it is read whole.
 */
final class CategoryLineage
{
    /**
     * @param  list<int>  $categoryIds
     * @return list<int> the given categories and every category above them, each once
     */
    public function withAncestors(array $categoryIds): array
    {
        if ($categoryIds === []) {
            return [];
        }

        $parents = DB::table('categories')->pluck('parent_id', 'id')->all();
        $found = [];

        foreach ($categoryIds as $id) {
            $node = $id;

            // A loop in stored data ends the walk at the first category seen twice.
            while ($node !== null && ! isset($found[$node])) {
                $found[$node] = true;
                $node = isset($parents[$node]) ? (int) $parents[$node] : null;
            }
        }

        return array_keys($found);
    }
}
