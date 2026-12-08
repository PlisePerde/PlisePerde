<?php

declare(strict_types=1);

namespace App\Services\Routing;

use App\Enums\PublicationStatus;
use App\Models\Category;
use App\Models\Page;
use App\Models\Post;
use App\Models\Product;
use App\Models\Slug;
use App\Services\Catalog\ProductCategories;
use App\Services\Localization\Locales;
use App\ValueObjects\RemovedAddress;

/**
 * What happens to the address of content that was removed for good (URL-50, CRW-07): an archived product sends its visitors to its
 * category (the primary one first); an archived category to the category its editor chose (AF-03); one without a live target, and any
 * other archived content, is gone.
 */
final readonly class RemovedContent
{
    /** How many archived categories are followed on the way to a live one; a longer chain is as good as a loop. */
    private const int MAX_CATEGORY_HOPS = 5;

    public function __construct(private Locales $locales, private SlugLookup $slugs, private ProductCategories $categories, private SlugRegistry $registry, private ContentUrl $urls) {}

    /**
     * Null when the path is not the address of removed content.
     */
    public function at(string $path): ?RemovedAddress
    {
        $address = $this->contentAddress($path);

        if ($address === null) {
            return null;
        }

        [$locale, $slug] = $address;
        $row = $this->slugs->find($locale, $slug);

        if (! $row instanceof Slug) {
            return null;
        }

        if ($row->product_id !== null) {
            $product = Product::query()->find($row->product_id);

            return $product instanceof Product && $product->status === PublicationStatus::Archived
                ? new RemovedAddress($this->categories->redirectPath($product, $locale))
                : null;
        }

        $model = match (true) {
            $row->category_id !== null => Category::query()->find($row->category_id),
            $row->page_id !== null => Page::query()->find($row->page_id),
            $row->post_id !== null => Post::query()->find($row->post_id),
            default => null,
        };

        if ($model === null || $model->status !== PublicationStatus::Archived) {
            return null;
        }

        return new RemovedAddress($model instanceof Category ? $this->categoryReplacement($model, $locale) : null);
    }

    /**
     * The live category an archived one was pointed at (AF-03). An archived target hands on to its own, a loop, a draft or a target
     * that is not live in the language leaves the address gone.
     */
    private function categoryReplacement(Category $category, string $locale): ?string
    {
        $seen = [$category->id];
        $current = $category;

        for ($hop = 0; $hop < self::MAX_CATEGORY_HOPS && $current->redirect_category_id !== null; $hop++) {
            $target = Category::query()->find($current->redirect_category_id);

            if (! $target instanceof Category || in_array($target->id, $seen, true)) {
                return null;
            }

            if ($target->status === PublicationStatus::Published) {
                $slug = $target->isPublishedIn($locale) ? $this->registry->slugOf($target, $locale) : null;

                return $slug === null ? null : $this->urls->path($slug, $locale);
            }

            if ($target->status !== PublicationStatus::Archived) {
                return null;
            }

            $seen[] = $target->id;
            $current = $target;
        }

        return null;
    }

    /**
     * @return array{string, string}|null language and slug of a canonical content path ("/slug/" or "/{locale}/slug/")
     */
    private function contentAddress(string $path): ?array
    {
        if (preg_match('#^/(?:([a-z]{2})/)?([a-z0-9-]+)/$#', $path, $match) !== 1 || strlen($match[2]) > 160) {
            return null;
        }

        $default = $this->locales->default()->code;

        if ($match[1] === '') {
            return [$default, $match[2]];
        }

        return $match[1] !== $default && $this->locales->isActive($match[1]) ? [$match[1], $match[2]] : null;
    }
}
