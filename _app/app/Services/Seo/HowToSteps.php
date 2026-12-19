<?php

declare(strict_types=1);

namespace App\Services\Seo;

use App\Models\Post;
use App\Services\Content\PageBlocks;
use Illuminate\Support\Facades\DB;

/**
 * The numbered steps of an instruction post, for the `HowTo` node (ADR-0851). Only posts of the guide categories named in
 * `seo.how_to_blog_category_slugs` carry it, and only when the article shows a numbered list under a heading; the steps are the
 * ones the page prints.
 */
final readonly class HowToSteps
{
    /**
     * @param  array<mixed>  $blocks  the content blocks of the post
     * @return array{name: string, steps: list<string>}|null
     */
    public function of(Post $post, string $title, array $blocks): ?array
    {
        if (! $this->isInstruction($post)) {
            return null;
        }

        $steps = PageBlocks::firstSteps($blocks);

        return $steps === null ? null : ['name' => $title, 'steps' => $steps['steps']];
    }

    private function isInstruction(Post $post): bool
    {
        $slugs = array_values(array_filter((array) config('seo.how_to_blog_category_slugs'), is_string(...)));

        if ($slugs === []) {
            return false;
        }

        return DB::table('blog_category_post as bcp')
            ->join('blog_categories as bc', 'bc.id', '=', 'bcp.blog_category_id')
            ->join('slugs as s', static fn ($join) => $join->on('s.page_id', '=', 'bc.page_id')->where('s.locale', '=', 'tr'))
            ->where('bcp.post_id', $post->id)
            ->whereIn('s.slug', $slugs)
            ->exists();
    }
}
