<?php

declare(strict_types=1);

namespace App\Services\Content;

use App\Exceptions\Content\PageException;
use App\Models\BlogCategory;
use App\Models\Page;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Keeps the category row of a blog category page next to its CMS page (spec 093): its place among the categories on the blog index. The
 * page text, address, status and SEO are saved by PageEditor.
 */
final readonly class BlogCategoryEditor
{
    public function __construct(private PageEditor $pages) {}

    /**
     * Saves a blog category page and its row in one transaction; a new page is always a blog category page.
     *
     * @param  array<string, mixed>  $data  the page form data and `category` (see `sync`)
     *
     * @throws PageException
     */
    public function save(?Page $page, array $data, User $actor, ?string $seen = null): Page
    {
        return DB::transaction(function () use ($page, $data, $actor, $seen): Page {
            $saved = $this->pages->save($page, $page instanceof Page ? $data : [...$data, 'kind' => Page::KIND_BLOG_CATEGORY], $actor, $seen);

            if ($saved->kind === Page::KIND_BLOG_CATEGORY) {
                $this->sync($saved, (array) ($data['category'] ?? []));
            }

            return $saved;
        });
    }

    /**
     * @param  array<string, mixed>  $data  sort_order
     */
    public function sync(Page $page, array $data): BlogCategory
    {
        if ($page->kind !== Page::KIND_BLOG_CATEGORY) {
            throw new \InvalidArgumentException('Only a blog category page has a category row.');
        }

        return BlogCategory::query()->updateOrCreate(['page_id' => $page->id], ['sort_order' => max(0, (int) ($data['sort_order'] ?? 0))]);
    }
}
