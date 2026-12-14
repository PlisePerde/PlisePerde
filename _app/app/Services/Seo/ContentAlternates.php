<?php

declare(strict_types=1);

namespace App\Services\Seo;

use App\Enums\PublicationStatus;
use App\Models\Category;
use App\Models\Page;
use App\Models\Post;
use App\Models\Product;
use App\Models\Slug;
use App\Services\Content\BlogCategoryPages;
use App\Services\Localization\Locales;
use App\Services\Routing\ContentUrl;
use App\Settings\SeoSettings;
use App\ValueObjects\SeoTarget;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * The hreflang set of one content page (SEO-24…SEO-28): one entry per indexable language the content is ready in, under the
 * language tag (`tr-TR`), plus `x-default` when the default language has it. The page head and the sitemap read the same answer, so they cannot disagree.
 */
final readonly class ContentAlternates
{
    public function __construct(private SeoSettings $seo, private Locales $locales, private ContentUrl $urls, private SeoMetaResolver $resolver, private BlogCategoryPages $blogCategories) {}

    /**
     * The content's addresses by language.
     *
     * @return Collection<string, string> language code => slug
     */
    public function slugsOf(Model $model): Collection
    {
        $column = match (true) {
            $model instanceof Product => 'product_id',
            $model instanceof Page => 'page_id',
            $model instanceof Post => 'post_id',
            $model instanceof Category => 'category_id',
            default => throw new \InvalidArgumentException('Unsupported content model '.$model::class),
        };

        return Slug::query()->where($column, $model->getKey())->pluck('slug', 'locale');
    }

    /**
     * The hreflang set of the content.
     *
     * @param  Collection<string, string>|null  $slugs  the model's slugs by language when the caller already has them (a sitemap reads them for a whole file at once)
     * @return array<string, string> hreflang => absolute URL; empty when the content has no address in the current language
     */
    public function for(Model $model, string $current, ?Collection $slugs = null): array
    {
        $slugs ??= $this->slugsOf($model);
        $own = $slugs->get($current);

        if (! is_string($own)) {
            return [];
        }

        // The rows of every language in one read.
        $this->resolver->prime([$model]);
        $alternates = [];
        $tags = [];

        foreach ($this->locales->active() as $locale) {
            $tags[$locale->code] = $locale->language_tag;
        }

        foreach ($this->seo->indexable_locales as $code) {
            $slug = $slugs->get($code);

            if (is_string($slug) && isset($tags[$code]) && $this->ready($model, $code)) {
                $alternates[$tags[$code]] = $model instanceof Page ? $this->urls->pageAbsolute($model, $slug, $code) : $this->urls->absolute($slug, $code);
            }
        }

        // x-default points at the `seo.x_default_locale` version; when that version is not indexable no x-default is written (SEO-25).
        $default = $this->seo->x_default_locale;

        if (isset($tags[$default], $alternates[$tags[$default]])) {
            $alternates['x-default'] = $alternates[$tags[$default]];
        }

        return $alternates;
    }

    /**
     * Whether the content may be listed in this language: published, translated, (pages, posts) marked ready, in an indexable
     * language and not set to `noindex` by the editor (a noindex page is never offered as an alternate or listed anywhere, SEO-23).
     */
    public function ready(Model $model, string $locale): bool
    {
        if (! $this->resolver->allowsIndexing(SeoTarget::of($model), $locale)) {
            return false;
        }

        return $this->readable($model, $locale);
    }

    /**
     * Whether visitors may open the content in this language: published, translated and (pages, posts) marked ready.
     */
    public function readable(Model $model, string $locale): bool
    {
        return match (true) {
            // A blog category answers only in a language where it holds a published post (ADR-0803).
            $model instanceof Page && $model->kind === Page::KIND_BLOG_CATEGORY => $model->status === PublicationStatus::Published && ($model->translation($locale)->is_ready ?? false) && $this->blogCategories->hasPosts($model, $locale),
            $model instanceof Page, $model instanceof Post => $model->status === PublicationStatus::Published && ($model->translation($locale)->is_ready ?? false),
            $model instanceof Product, $model instanceof Category => $model->status === PublicationStatus::Published && $model->isPublishedIn($locale),
            default => false,
        };
    }
}
