<?php

declare(strict_types=1);

namespace App\Services\Content;

use App\Models\BlogCategory;
use App\Models\Post;
use Illuminate\Support\Facades\DB;

/**
 * The categories of one post (spec 093): any number of them, at most one primary. The primary category is the one the editor named
 * when it is among the chosen ones, otherwise the first chosen; a post with no category has none.
 */
final class BlogCategoryAssignments
{
    /**
     * Replaces the categories of a post.
     *
     * @param  list<int|string>  $categoryIds  every category the post belongs to
     * @param  int|string|null  $primaryId  the primary category; it joins the chosen ones when it is not among them
     */
    public function sync(Post $post, array $categoryIds, int|string|null $primaryId): void
    {
        $known = BlogCategory::query()->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all();
        $chosen = array_values(array_unique(array_filter(array_map('intval', $categoryIds), static fn (int $id): bool => in_array($id, $known, true))));
        $primary = is_numeric($primaryId) && in_array((int) $primaryId, $known, true) ? (int) $primaryId : null;

        if ($primary !== null && ! in_array($primary, $chosen, true)) {
            array_unshift($chosen, $primary);
        }

        $primary ??= $chosen[0] ?? null;

        DB::table('blog_category_post')->where('post_id', $post->id)->delete();

        foreach ($chosen as $id) {
            DB::table('blog_category_post')->insert(['blog_category_id' => $id, 'post_id' => $post->id, 'is_primary' => $id === $primary, 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    /**
     * The ids of the categories a post belongs to and the primary one.
     *
     * @return array{ids: list<int>, primary: int|null}
     */
    public function of(Post $post): array
    {
        $rows = DB::table('blog_category_post')->where('post_id', $post->id)->orderByDesc('is_primary')->orderBy('id')->get(['blog_category_id', 'is_primary']);

        return [
            'ids' => array_values(array_map(static fn (\stdClass $row): int => (int) $row->blog_category_id, $rows->all())),
            'primary' => $rows->firstWhere('is_primary', 1)?->blog_category_id !== null ? (int) $rows->firstWhere('is_primary', 1)->blog_category_id : null,
        ];
    }
}
