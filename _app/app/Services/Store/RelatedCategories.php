<?php

declare(strict_types=1);

namespace App\Services\Store;

use App\Data\Media\ResponsiveImage;
use App\Enums\PublicationStatus;
use App\Models\Category;
use App\Models\Slug;
use App\Services\Media\DefaultPictures;
use App\Services\Media\ResponsiveImages;
use App\Services\Routing\ContentUrl;

/**
 * Where a visitor can go from a category with nothing to sell: its published parent and siblings, else the other root categories
 * (error-empty-states.md §3), each with its cover picture so the empty page can show them as tiles.
 */
final readonly class RelatedCategories
{
    private const int LIMIT = 12;

    public function __construct(private ContentUrl $urls, private ResponsiveImages $images, private DefaultPictures $defaults) {}

    /**
     * @return list<array{label: string, name: string, url: string, image: string|null, picture: ResponsiveImage|null}>
     */
    public function for(Category $category, string $locale): array
    {
        $categories = Category::query()->withTranslationIn($locale)->where('status', PublicationStatus::Published)->whereKeyNot($category->id)
            ->where(static function ($query) use ($category): void {
                if ($category->parent_id === null) {
                    $query->whereNull('parent_id');
                } else {
                    $query->whereKey($category->parent_id)->orWhere('parent_id', $category->parent_id);
                }
            })->orderByRaw('parent_id is not null')->with('media')->orderBy('sort_order')->limit(self::LIMIT)->get();
        $slugs = Slug::query()->whereIn('category_id', $categories->modelKeys())->where('locale', $locale)->pluck('slug', 'category_id');
        $links = [];

        foreach ($categories as $related) {
            $slug = $slugs->get($related->id);

            if (is_string($slug) && $related->hasTranslation($locale)) {
                $name = (string) $related->translated('name', $locale);
                $cover = $related->getFirstMedia('cover') ?? $this->defaults->category();
                $image = $cover === null ? null : ($cover->hasGeneratedConversion('small') ? $cover->getUrl('small') : $cover->getUrl());
                $links[] = ['label' => $name, 'name' => $name, 'url' => $this->urls->path($slug, $locale), 'image' => $image, 'picture' => $this->images->for($cover)];
            }
        }

        return $links;
    }
}
