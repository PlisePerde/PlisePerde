<?php

declare(strict_types=1);

namespace App\Services\Catalog\Colours;

use App\Data\Catalog\ColourFamilyGroup;
use App\Enums\PublicationStatus;
use App\Enums\VariantStatus;
use App\Models\ColourSeries;
use App\Models\Product;
use App\Models\Slug;
use App\Services\Routing\ContentUrl;
use App\Services\Seo\SeoMetaResolver;
use App\Settings\SeoSettings;
use App\ValueObjects\SeoTarget;
use Illuminate\Support\Facades\DB;

/**
 * Which pages of a colour series search engines may be told are one family in a language (ADR-0753): a member has its own
 * address there, is published and indexable, has its own named colour that no other member has, and at most one active variant.
 * Fewer than two such members are no family.
 */
final class ColourSeriesFamilies
{
    private const int SMALLEST_FAMILY = 2;

    /** @var array<string, ?ColourFamilyGroup> series id and language => its family, worked out once per instance */
    private array $known = [];

    public function __construct(
        private readonly ProductColours $colours,
        private readonly ContentUrl $urls,
        private readonly SeoMetaResolver $indexing,
        private readonly SeoSettings $seo,
    ) {}

    /**
     * The family the product belongs to in the language, or null when it is not a member of one.
     */
    public function of(Product $product, string $locale): ?ColourFamilyGroup
    {
        $series = DB::table('colour_series_products')->where('product_id', $product->id)->value('colour_series_id');

        return $series === null ? null : $this->inSeries((int) $series, $product->id, $locale);
    }

    /**
     * The same answer for a caller that already knows the series of the product (the feed reads them per chunk).
     */
    public function inSeries(int $seriesId, int $productId, string $locale): ?ColourFamilyGroup
    {
        $key = $seriesId.':'.$locale;

        if (! array_key_exists($key, $this->known)) {
            $this->known[$key] = $this->build($seriesId, $locale);
        }

        $family = $this->known[$key];

        return $family instanceof ColourFamilyGroup && isset($family->members[$productId]) ? $family : null;
    }

    private function build(int $seriesId, string $locale): ?ColourFamilyGroup
    {
        $series = ColourSeries::query()->with(['translations', 'products.translations'])->where('is_active', true)->find($seriesId);

        if (! $series instanceof ColourSeries || ! in_array($locale, $this->seo->indexable_locales, true)) {
            return null;
        }

        $name = trim((string) $series->translated('name', $locale));

        if ($name === '') {
            return null;
        }

        $ids = array_values(array_map(static fn (Product $product): int => $product->id, $series->products->all()));
        $slugs = Slug::query()->whereIn('product_id', $ids)->where('locale', $locale)->pluck('slug', 'product_id');
        $variants = DB::table('product_variants')->whereIn('product_id', $ids)->where('status', VariantStatus::Active->value)->groupBy('product_id')->selectRaw('product_id, count(*) as total')->pluck('total', 'product_id');
        $members = [];
        $this->colours->primeMany($ids);
        $this->indexing->primeProducts($ids);

        foreach ($series->products->sortBy([['catalog_sort_key', 'asc'], ['id', 'asc']]) as $product) {
            $slug = $slugs[$product->id] ?? null;
            $colour = $this->colours->label($this->colours->own($product->id), $locale);

            if ($product->status !== PublicationStatus::Published || ! $product->isPublishedIn($locale) || ! is_string($slug) || $colour === null
                || (int) ($variants[$product->id] ?? 0) > 1 || ! $this->indexing->allowsIndexing(SeoTarget::of($product), $locale)) {
                continue;
            }

            $members[$product->id] = ['url' => $this->urls->absolute($slug, $locale), 'colour' => $colour];
        }

        $shared = array_filter(array_count_values(array_column($members, 'colour')), static fn (int $times): bool => $times > 1);
        $members = array_filter($members, static fn (array $member): bool => ! isset($shared[$member['colour']]));

        if (count($members) < self::SMALLEST_FAMILY) {
            return null;
        }

        $description = trim((string) $series->translated('description', $locale));

        return new ColourFamilyGroup($series->public_id, $name, $description === '' ? null : $description, $members);
    }
}
