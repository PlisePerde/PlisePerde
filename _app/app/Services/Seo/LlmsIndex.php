<?php

declare(strict_types=1);

namespace App\Services\Seo;

use App\Enums\PublicationStatus;
use App\Models\Category;
use App\Models\Page;
use App\Models\Post;
use App\Models\Product;
use App\Models\Slug;
use App\Services\Content\LiveFacts;
use App\Services\Content\PageEditor;
use App\Services\Legal\LegalPages;
use App\Services\Store\ProductText;
use App\ValueObjects\SeoTarget;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * What `llms.txt` and `llms-full.txt` list for one language, in one fixed order (AI-15): key guides (cornerstone), categories,
 * products (the ones the home page features first, then the newest), guides and comparisons, blog posts (newest first), company
 * pages, then legal documents as the optional section. A page is listed in the languages it is ready and indexable in, unless the
 * editor switched it off for `llms.txt` in the SEO panel (AI-14).
 */
final readonly class LlmsIndex
{
    /** The llms.txt section for secondary documents (legal pages); it is the first to be dropped when llms-full.txt is too large (AI-15, AI-16). */
    public const string OPTIONAL_SECTION = 'optional';

    /** Blog posts are dropped after the optional documents, oldest first (AI-16). */
    public const string POSTS_SECTION = 'posts';

    private const int DESCRIPTION_LIMIT = 155;

    private const int FEATURED_LIMIT = 100;

    public function __construct(private SeoMetaResolver $resolver, private LegalPages $legal, private ContentAlternates $alternates, private ProductText $text) {}

    /**
     * @return array<string, list<array{name: string, slug: string, description: string|null, brand?: true, blogCategory?: true}>> section key => entries; empty sections are left out
     */
    public function sections(string $locale): array
    {
        $posts = Post::query()->withTranslationIn($locale)->where('status', PublicationStatus::Published)->orderByDesc('published_at')->orderByDesc('id')->get();
        $pages = Page::query()->withTranslationIn($locale)->where('status', PublicationStatus::Published)->whereNotIn('kind', ['legal', Page::KIND_HOME])->orderBy('id')->get();
        $guideKinds = [...PageEditor::BYLINE_KINDS, 'faq'];
        $sections = [
            'cornerstone' => $this->models($posts->where('is_cornerstone', true), 'post_id', $locale, 'title'),
            'categories' => $this->models(Category::query()->withTranslationIn($locale)->where('status', PublicationStatus::Published)->orderBy('sort_order')->orderBy('id')->get(), 'category_id', $locale, 'name'),
            'products' => $this->models($this->products($locale), 'product_id', $locale, 'name'),
            'guides' => $this->models($pages->whereIn('kind', $guideKinds), 'page_id', $locale, 'title'),
            self::POSTS_SECTION => $this->models($posts->where('is_cornerstone', false), 'post_id', $locale, 'title'),
            'pages' => $this->models($pages->whereNotIn('kind', $guideKinds), 'page_id', $locale, 'title'),
            self::OPTIONAL_SECTION => $this->legalEntries($locale),
        ];

        return array_filter($sections, static fn (array $entries): bool => $entries !== []);
    }

    /**
     * The products the home page features come first, then every other one, newest first.
     *
     * @return Collection<int, Product>
     */
    private function products(string $locale): Collection
    {
        $featured = [];
        $home = Page::query()->where('kind', Page::KIND_HOME)->first();

        foreach ((array) ($home?->translation($locale)?->getAttribute('content_blocks')['blocks'] ?? []) as $block) {
            if (is_array($block) && ($block['type'] ?? null) === 'products') {
                $featured = [...$featured, ...array_filter((array) ($block['product_ids'] ?? []), is_string(...))];
            }
        }

        $featured = array_flip(array_slice(array_values(array_unique($featured)), 0, self::FEATURED_LIMIT));

        return Product::query()->with('translations')->where('status', PublicationStatus::Published)->newestFirst()->get()
            ->sortBy(static fn (Product $product): int => $featured[$product->public_id] ?? PHP_INT_MAX)->values();
    }

    /**
     * @param  iterable<Category|Page|Post|Product>  $models
     * @return list<array{name: string, slug: string, description: string|null, brand?: true, blogCategory?: true}>
     */
    private function models(iterable $models, string $column, string $locale, string $nameField): array
    {
        $entries = [];
        $models = collect($models);
        // One slug query and one SEO query for the whole section, not one pair per model.
        $slugs = Slug::query()->whereIn($column, $models->map(static fn (Model $model): mixed => $model->getKey())->all())->where('locale', $locale)->pluck('slug', $column);
        $this->resolver->prime($models);

        foreach ($models as $model) {
            $slug = $slugs->get($model->getKey());
            $name = $model->translation($locale)?->getAttribute($nameField);

            if (! is_string($slug) || ! is_string($name) || ! $this->alternates->ready($model, $locale) || $this->resolver->row(SeoTarget::of($model), $locale)?->include_in_llms_txt === false) {
                continue;
            }

            // A brand page lives one level below the root (`/marka/{slug}/`, ADR-0777), so its line must not use the root address; a blog category page does the same (ADR-0803).
            $entries[] = ['name' => $name, 'slug' => $slug, 'description' => $this->description($model, $locale), ...($model instanceof Page && $model->kind === Page::KIND_BRAND ? ['brand' => true] : []), ...($model instanceof Page && $model->kind === Page::KIND_BLOG_CATEGORY ? ['blogCategory' => true] : [])];
        }

        return $entries;
    }

    private function description(Model $model, string $locale): ?string
    {
        $row = $this->resolver->row(SeoTarget::of($model), $locale);
        $text = $row->meta_description ?? match (true) {
            $model instanceof Product => $this->text->short($model, $locale),
            $model instanceof Category => $model->translated('description', $locale),
            $model instanceof Page => $model->translation($locale)?->getAttribute('summary'),
            default => $model instanceof Post ? $model->translation($locale)?->getAttribute('excerpt') : null,
        };
        // A live token (`{year}`, a price) reads as on the page (LiveFacts, ADR-0840).
        $text = $this->text->plain(is_string($text) ? app(LiveFacts::class)->fill($text, $locale) : null);

        return $text === null ? null : WordLimit::of($text, self::DESCRIPTION_LIMIT);
    }

    /**
     * @return list<array{name: string, slug: string, description: string|null, brand?: true, blogCategory?: true}>
     */
    private function legalEntries(string $locale): array
    {
        $entries = [];

        /** @var array<string, array<string, string>> $pages */
        $pages = config('legal.pages');

        foreach ($pages as $code => $slugs) {
            $slug = $slugs[$locale] ?? null;

            if ($slug !== null && $this->resolver->isIndexableLocale($locale) && $this->legal->find($code, $locale) !== null) {
                $entries[] = ['name' => (string) __('store.legal.documents.'.$code, [], $locale), 'slug' => $slug, 'description' => null];
            }
        }

        return $entries;
    }
}
