<?php

declare(strict_types=1);

namespace App\Services\Seo;

use App\Enums\PublicationStatus;
use App\Models\Category;
use App\Models\Page;
use App\Models\Slug;
use App\Services\Content\PageEditor;
use App\Services\Routing\ContentUrl;
use Illuminate\Database\Eloquent\Collection;

/**
 * The internal links that tie the content types together (CRW-24): a blog post links the shop's main categories, a product
 * links the guides. Only indexable pages are linked (AI-08).
 */
final readonly class RelatedLinks
{
    public function __construct(private ContentAlternates $alternates, private ContentUrl $urls) {}

    /**
     * @return list<array{name: string, url: string, slug: string}>
     */
    public function categories(string $locale): array
    {
        $categories = Category::query()->with('translations')->where('status', PublicationStatus::Published)->whereNull('parent_id')->orderBy('sort_order')->orderBy('id')->limit(config()->integer('seo.related_links'))->get();

        return $this->links($categories, 'category_id', 'name', $locale);
    }

    /**
     * The guide the editor picked for one product, and nothing else: a product without a pick shows no guide section.
     *
     * @return list<array{name: string, url: string, slug: string}>
     */
    public function chosenGuide(string $locale, ?int $pageId): array
    {
        return $pageId === null ? [] : $this->links(Page::query()->with('translations')->whereKey($pageId)->where('status', PublicationStatus::Published)->get(), 'page_id', 'title', $locale);
    }

    /**
     * @return list<array{name: string, url: string, slug: string}>
     */
    public function guides(string $locale, ?int $chosenPageId = null): array
    {
        // The editor's own pick replaces the general list while that page is published in this language (U-09).
        if ($chosenPageId !== null) {
            $chosen = $this->links(Page::query()->with('translations')->whereKey($chosenPageId)->where('status', PublicationStatus::Published)->get(), 'page_id', 'title', $locale);

            if ($chosen !== []) {
                return $chosen;
            }
        }

        $pages = Page::query()->with('translations')->where('status', PublicationStatus::Published)->whereIn('kind', PageEditor::BYLINE_KINDS)->orderBy('id')->limit(config()->integer('seo.related_links'))->get();

        return $this->links($pages, 'page_id', 'title', $locale);
    }

    /**
     * @param  Collection<int, Category>|Collection<int, Page>  $models
     * @return list<array{name: string, url: string, slug: string}>
     */
    private function links(Collection $models, string $column, string $field, string $locale): array
    {
        if ($models->isEmpty()) {
            return [];
        }

        $slugs = Slug::query()->whereIn($column, $models->modelKeys())->where('locale', $locale)->pluck('slug', $column);
        $links = [];

        foreach ($models as $model) {
            $slug = $slugs->get($model->getKey());
            $name = $model->translation($locale)?->getAttribute($field);

            if (is_string($slug) && is_string($name) && $this->alternates->ready($model, $locale)) {
                $links[] = ['name' => $name, 'url' => $this->urls->absolute($slug, $locale), 'slug' => $slug];
            }
        }

        return $links;
    }
}
