<?php

declare(strict_types=1);

namespace App\Services\Store;

use App\Data\Media\ResponsiveImage;
use App\Enums\PublicationStatus;
use App\Models\Category;
use App\Models\Slug;
use App\Services\Cache\RequestMemo;
use App\Services\Media\DefaultPictures;
use App\Services\Media\ResponsiveImages;
use App\Services\Routing\ContentUrl;
use App\Services\Routing\CurrentPath;
use Illuminate\Database\Eloquent\Collection;

/**
 * Published root categories with their localized name and address; the header menu and the home page read the same list.
 */
final readonly class StoreMenu
{
    /** The longest list any surface shows (the drawer and the category sheet list every root category). */
    private const int MAX = 50;

    public function __construct(private ContentUrl $urls, private RequestMemo $memo, private ResponsiveImages $images, private DefaultPictures $defaults) {}

    /**
     * @return list<array{id: int, category: string, label: string, header_label: string|null, name: string, url: string, active: bool, image: string|null, picture: ResponsiveImage|null}>
     */
    public function categories(int $limit = 6): array
    {
        $locale = app()->getLocale();
        $current = CurrentPath::get();

        // One read for the request; the header, the home page and the drawer take the first rows they need.
        return array_slice($this->memo->remember(implode(':', ['store-menu', $locale, $current]), fn (): array => $this->build($locale, $current)), 0, $limit);
    }

    /**
     * The published root categories of a language, for a list that is built outside a page of that language.
     *
     * @return list<array{id: int, category: string, label: string, header_label: string|null, name: string, url: string, active: bool, image: string|null, picture: ResponsiveImage|null}>
     */
    public function rootsIn(string $locale, int $limit): array
    {
        return array_slice($this->build($locale, ''), 0, max(0, $limit));
    }

    /**
     * The published categories directly under one, with their picture (K-01).
     *
     * @return list<array{id: int, category: string, label: string, header_label: string|null, name: string, url: string, active: bool, image: string|null, picture: ResponsiveImage|null}>
     */
    public function childrenOf(int $categoryId, string $locale): array
    {
        return $this->build($locale, '', $categoryId);
    }

    /**
     * The first published category of a language, where the closing button of the default home page leads.
     */
    public function firstCategoryUrl(string $locale): ?string
    {
        return $this->build($locale, '')[0]['url'] ?? null;
    }

    /**
     * The header, the mobile drawer and the home page ask for the same list, and every category needs its address and name: one
     * query each for the categories, their addresses and their translations.
     *
     * @return list<array{id: int, category: string, label: string, header_label: string|null, name: string, url: string, active: bool, image: string|null, picture: ResponsiveImage|null}>
     */
    private function build(string $locale, string $current, ?int $parentId = null): array
    {
        // A root category kept out of the menus (ADR-0832) is reached from its own link only; its children are listed as before.
        $categories = Category::query()->withTranslationIn($locale)->with('media')->where('parent_id', $parentId)->where('status', PublicationStatus::Published)
            ->when($parentId === null, static fn ($query) => $query->where('show_in_menus', true))->orderBy('sort_order')->limit(self::MAX)->get();

        return $this->present($categories, $locale, $current);
    }

    /**
     * The published categories with these public ids, at any depth, keyed by public id: what a block that points at a category needs.
     *
     * @param  list<string>  $publicIds
     * @return array<string, array{id: int, category: string, label: string, header_label: string|null, name: string, url: string, active: bool, image: string|null, picture: ResponsiveImage|null}>
     */
    public function byPublicIds(array $publicIds, string $locale): array
    {
        if ($publicIds === []) {
            return [];
        }

        $categories = Category::query()->withTranslationIn($locale)->with('media')->whereIn('public_id', $publicIds)->where('status', PublicationStatus::Published)->get();

        return array_column($this->present($categories, $locale, ''), null, 'category');
    }

    /**
     * @param  Collection<int, Category>  $categories
     * @return list<array{id: int, category: string, label: string, header_label: string|null, name: string, url: string, active: bool, image: string|null, picture: ResponsiveImage|null}>
     */
    private function present(Collection $categories, string $locale, string $current): array
    {
        $slugs = Slug::query()->whereIn('category_id', $categories->modelKeys())->where('locale', $locale)->pluck('slug', 'category_id');
        $items = [];

        foreach ($categories as $category) {
            $slug = $slugs->get($category->id);

            if (is_string($slug) && $category->isPublishedIn($locale)) {
                $name = (string) $category->translated('name', $locale);
                $url = $this->urls->path($slug, $locale);
                $cover = $category->getFirstMedia('cover') ?? $this->defaults->category();
                // The desktop header's main menu may carry a shorter name (ADR-0828); every other place keeps the name.
                $header = trim((string) $category->translated('header_title', $locale));
                $items[] = ['id' => $category->id, 'category' => $category->public_id, 'label' => $name, 'header_label' => $header === '' ? null : $header, 'name' => $name, 'url' => $url, 'active' => $url === $current, 'image' => $cover === null ? null : ($cover->hasGeneratedConversion('small') ? $cover->getUrl('small') : $cover->getUrl()), 'picture' => $this->images->for($cover)];
            }
        }

        return $items;
    }
}
