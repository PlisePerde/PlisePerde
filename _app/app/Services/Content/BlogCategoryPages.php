<?php

declare(strict_types=1);

namespace App\Services\Content;

use App\Enums\PublicationStatus;
use App\Models\BlogCategory;
use App\Models\Page;
use App\Models\PageTranslation;
use App\Models\Slug;
use App\Services\Localization\Locales;
use App\Services\Routing\ContentUrl;
use App\Services\Routing\StorePages;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * The blog categories as pages (spec 093, ADR-0803): the blog index lists one card per category, a category page lists the posts it
 * holds and leads to the other categories, and a post card names its primary category. Everything reads the stored pages, so a
 * title changed on a category page changes its card, its breadcrumb and its structured data at once. A category that is not
 * published and ready in the language shown, or that holds no published post there, is never listed or linked and answers 404.
 *
 * @phpstan-type Link array{name: string, title: string, summary: string|null, url: string, path: string, count: int}
 * @phpstan-type Crumb array{name: string, url: string}
 */
final class BlogCategoryPages
{
    /** @var array<string, Collection<int, BlogCategory>> the visible categories of one language, read once per request */
    private array $loaded = [];

    public function __construct(private ContentUrl $urls, private StorePages $pages, private Locales $locales) {}

    /**
     * The category row of a blog category page; null for any other page.
     */
    public function categoryOf(Page $page): ?BlogCategory
    {
        return $page->kind === Page::KIND_BLOG_CATEGORY ? BlogCategory::query()->where('page_id', $page->id)->first() : null;
    }

    /**
     * The category page an address names in a language, with its category row; null when the slug belongs to no category page.
     *
     * @return array{page: Page, category: BlogCategory}|null
     */
    public function pageFor(string $slug, string $locale): ?array
    {
        $pageId = Slug::query()->where('locale', $locale)->where('slug', $slug)->value('page_id');
        $page = $pageId === null ? null : Page::query()->where('kind', Page::KIND_BLOG_CATEGORY)->find($pageId);
        $category = $page instanceof Page ? BlogCategory::query()->where('page_id', $page->id)->first() : null;

        return $page instanceof Page && $category instanceof BlogCategory ? ['page' => $page, 'category' => $category] : null;
    }

    /**
     * Whether the category holds a published post that is ready in the language and has an address there.
     */
    public function hasPosts(Page $page, string $locale): bool
    {
        $category = $this->categoryOf($page);

        return $category instanceof BlogCategory && $this->postCount($category, $locale) > 0;
    }

    /**
     * How many published posts of the language the category holds.
     */
    public function postCount(BlogCategory $category, string $locale): int
    {
        return $this->postRows($category, $locale)->count();
    }

    /**
     * The ids of the posts the category holds in the language, newest first.
     *
     * @return list<int>
     */
    public function postIds(BlogCategory $category, string $locale): array
    {
        return array_values(array_map('intval', $this->postRows($category, $locale)->pluck('post_id')->all()));
    }

    /**
     * One card per visible category, in the order set on the screen.
     *
     * @return list<Link>
     */
    public function cards(string $locale): array
    {
        return $this->links($this->visible($locale), $locale);
    }

    /**
     * The other categories, for the links at the end of a category page.
     *
     * @return list<Link>
     */
    public function others(BlogCategory $category, string $locale): array
    {
        return $this->links($this->visible($locale)->reject(static fn (BlogCategory $other): bool => $other->id === $category->id), $locale);
    }

    /**
     * The category page of a category id, when it is visible in the language.
     *
     * @return Link|null
     */
    public function linkOf(int $categoryId, string $locale): ?array
    {
        $category = $this->visible($locale)->first(static fn (BlogCategory $candidate): bool => $candidate->id === $categoryId);

        return $category instanceof BlogCategory ? ($this->links(new Collection([$category]), $locale)[0] ?? null) : null;
    }

    /**
     * The blog index as the step above a category page in its breadcrumb.
     *
     * @return Crumb
     */
    public function blogCrumb(string $locale): array
    {
        return ['name' => (string) __('store.blog.title', [], $locale), 'url' => rtrim($this->urls->absolute('', $locale), '/').$this->pages->path('blog', $locale)];
    }

    /**
     * The categories a post may be given in the panel, by the page title of the main language.
     *
     * @return array<int, string> category id => name
     */
    public function choices(): array
    {
        $default = $this->locales->default()->code;
        $choices = [];

        foreach (BlogCategory::query()->whereHas('page', static fn ($pages) => $pages->where('kind', Page::KIND_BLOG_CATEGORY)->where('status', '<>', PublicationStatus::Archived->value))->with('page.translations')->orderBy('sort_order')->orderBy('id')->get() as $category) {
            $translations = $category->page instanceof Page ? $category->page->translations : collect();
            $title = ($translations->firstWhere('locale', $default) ?? $translations->first())?->title;
            $choices[$category->id] = (string) ($title ?? '#'.$category->id);
        }

        return $choices;
    }

    /**
     * The categories a post carries, primary first, that are visible in the language.
     *
     * @return list<array{id: int, name: string, url: string, primary: bool}>
     */
    public function ofPost(int $postId, string $locale): array
    {
        $assigned = DB::table('blog_category_post')->where('post_id', $postId)->orderByDesc('is_primary')->orderBy('id')->get(['blog_category_id', 'is_primary']);
        $visible = $this->visible($locale)->keyBy('id');
        $found = [];

        foreach ($assigned as $row) {
            $category = $visible->get((int) $row->blog_category_id);
            $link = $category instanceof BlogCategory ? $this->links(new Collection([$category]), $locale)[0] ?? null : null;

            if ($link !== null) {
                $found[] = ['id' => $category->id, 'name' => $link['name'], 'url' => $link['url'], 'primary' => (bool) $row->is_primary];
            }
        }

        return $found;
    }

    /**
     * Every published category page that is ready in the language and holds a published post there.
     *
     * @return Collection<int, BlogCategory>
     */
    private function visible(string $locale): Collection
    {
        return $this->loaded[$locale] ??= BlogCategory::query()
            ->whereHas('page', static fn ($pages) => $pages->where('kind', Page::KIND_BLOG_CATEGORY)->where('status', PublicationStatus::Published))
            ->with(['page.translations' => static fn ($translations) => $translations->select(['id', 'page_id', 'locale', 'title', 'summary', 'is_ready'])])
            ->orderBy('sort_order')->orderBy('id')->get()
            ->filter(fn (BlogCategory $category): bool => $category->page?->translation($locale)?->is_ready === true && $this->postCount($category, $locale) > 0)
            ->values();
    }

    /**
     * @return Collection<int, \stdClass> the posts of the category that are published and ready in the language and have an address there
     */
    private function postRows(BlogCategory $category, string $locale): Collection
    {
        return DB::table('blog_category_post as bcp')
            ->join('posts as p', 'p.id', '=', 'bcp.post_id')
            ->join('post_translations as t', static fn ($join) => $join->on('t.post_id', '=', 'p.id')->where('t.locale', $locale)->where('t.is_ready', true))
            ->join('slugs as s', static fn ($join) => $join->on('s.post_id', '=', 'p.id')->where('s.locale', $locale))
            ->where('bcp.blog_category_id', $category->id)->where('p.status', PublicationStatus::Published->value)
            ->orderByDesc('p.is_cornerstone')->orderByDesc('p.published_at')->orderByDesc('p.id')
            ->get(['bcp.post_id']);
    }

    /**
     * @param  Collection<int, BlogCategory>  $categories
     * @return list<Link>
     */
    private function links(Collection $categories, string $locale): array
    {
        $slugs = Slug::query()->where('locale', $locale)->whereIn('page_id', $categories->pluck('page_id'))->pluck('slug', 'page_id');
        $links = [];

        foreach ($categories as $category) {
            $translation = $category->page?->translation($locale);
            $slug = $slugs->get($category->page_id);

            if ($translation instanceof PageTranslation && is_string($slug)) {
                $links[] = [
                    'name' => $translation->title, 'title' => $translation->title, 'summary' => $translation->summary,
                    'url' => $this->urls->blogCategoryAbsolute($slug, $locale), 'path' => $this->urls->blogCategoryPath($slug, $locale), 'count' => $this->postCount($category, $locale),
                ];
            }
        }

        return $links;
    }
}
