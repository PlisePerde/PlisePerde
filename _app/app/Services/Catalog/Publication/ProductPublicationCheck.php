<?php

declare(strict_types=1);

namespace App\Services\Catalog\Publication;

use App\Data\Catalog\PublicationCandidate;
use App\Data\Catalog\PublicationFailure;
use App\Models\Category;
use App\Models\Product;
use App\Services\Content\RichText;
use App\Services\Localization\Locales;
use App\Services\Localization\TurkishText;
use App\Services\Routing\SlugRegistry;

/**
 * The publication gate (KAT-05, catalog.md §2.2): a product is published only when all numbered conditions hold. Condition 8
 * is the photo rule of content-media.md ICR-53 and can be switched off with `catalog.publication.requires_photo`.
 */
final readonly class ProductPublicationCheck
{
    public function __construct(
        private PriceDataConditions $prices,
        private ConfigurationConditions $configurations,
        private PackagingConditions $packaging,
        private Locales $locales,
        private SlugRegistry $slugs,
        private TurkishText $text,
    ) {}

    /**
     * @return list<PublicationFailure> ordered by condition number; empty when the product may be published
     */
    public function failures(PublicationCandidate $candidate): array
    {
        $failures = [
            ...$this->textFailures($candidate),
            ...$this->prices->failures($candidate),
            ...$this->configurations->failures($candidate),
            ...$this->categoryFailures($candidate),
            ...$this->photoFailures($candidate),
            ...$this->packaging->failures($candidate),
        ];

        usort($failures, static fn (PublicationFailure $a, PublicationFailure $b): int => $a->condition <=> $b->condition);

        return $failures;
    }

    /**
     * The candidate of a stored product, for checks outside the product form (import, launch check, tests).
     */
    public function stored(Product $product): PublicationCandidate
    {
        $locale = $this->locales->default()->code;
        $name = $product->translated('name', $locale);
        $description = $product->translated('description', $locale);
        $categories = $product->categories()->get();
        $primary = $categories->first(static fn (Category $category): bool => (bool) data_get($category, 'pivot.is_primary'));

        return new PublicationCandidate(
            $product,
            is_string($name) ? $name : null,
            $this->slugs->slugOf($product, $locale),
            is_string($description) && RichText::plain($description) !== '' ? RichText::plain($description) : null,
            array_values($categories->map(static fn (Category $category): int => $category->id)->all()),
            $primary?->id,
            $product->getMedia(Product::GALLERY_COLLECTION)->whereNull('trashed_at')->count(),
        );
    }

    /**
     * @return list<PublicationFailure>
     */
    private function textFailures(PublicationCandidate $candidate): array
    {
        $name = trim((string) $candidate->defaultName);

        if ($name === '') {
            return [new PublicationFailure(1, 'default_name_missing')];
        }

        $slug = trim((string) $candidate->defaultSlug) !== '' ? (string) $candidate->defaultSlug : $this->text->slug($name, $this->locales->default()->code);

        if ($slug === '') {
            return [new PublicationFailure(1, 'default_slug_missing')];
        }

        return trim((string) $candidate->defaultDescription) === '' ? [new PublicationFailure(1, 'default_description_missing')] : [];
    }

    /**
     * @return list<PublicationFailure>
     */
    private function categoryFailures(PublicationCandidate $candidate): array
    {
        if ($candidate->categoryIds === [] && $candidate->primaryCategoryId === null) {
            return [new PublicationFailure(7, 'category_missing')];
        }

        return $candidate->primaryCategoryId === null ? [new PublicationFailure(7, 'primary_category_missing')] : [];
    }

    /**
     * @return list<PublicationFailure>
     */
    private function photoFailures(PublicationCandidate $candidate): array
    {
        return config()->boolean('catalog.publication.requires_photo') && $candidate->galleryCount === 0 ? [new PublicationFailure(8, 'photo_missing')] : [];
    }
}
