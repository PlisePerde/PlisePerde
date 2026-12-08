<?php

declare(strict_types=1);

namespace App\Services\Catalog;

use App\Exceptions\Catalog\CategoryCycleException;
use App\Models\Category;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Moves categories without creating cycles (KAT-09). Moves run one at a time under a single lock: a row lock on the moved category
 * alone would let two moves (X under Y and Y under X) each pass the check on different rows and together close a loop.
 */
final class CategoryTree
{
    private const string LOCK = 'category-tree-move';

    /**
     * @throws LockTimeoutException when another move does not finish within `listing.category_move_lock_seconds`
     */
    public function move(Category $category, ?Category $newParent): void
    {
        $wait = config()->integer('listing.category_move_lock_seconds');

        Cache::lock(self::LOCK, $wait * 2)->block($wait, fn () => $this->moveLocked($category, $newParent));
    }

    private function moveLocked(Category $category, ?Category $newParent): void
    {
        DB::transaction(function () use ($category, $newParent): void {
            if ($newParent instanceof Category) {
                Category::query()->whereKey($category->id)->lockForUpdate()->first();
                $this->assertNotDescendant($category->id, $newParent->id);
            }

            $category->forceFill(['parent_id' => $newParent?->id])->save();
        });
    }

    private function assertNotDescendant(int $categoryId, int $candidateParentId): void
    {
        $cursor = $candidateParentId;
        $seen = [];

        while ($cursor !== null) {
            if ($cursor === $categoryId) {
                throw CategoryCycleException::for($categoryId, $candidateParentId);
            }

            if (isset($seen[$cursor])) {
                return;
            }

            $seen[$cursor] = true;
            $cursor = Category::query()->whereKey($cursor)->value('parent_id');
        }
    }
}
