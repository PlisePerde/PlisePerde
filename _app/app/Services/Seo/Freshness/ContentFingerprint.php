<?php

declare(strict_types=1);

namespace App\Services\Seo\Freshness;

use App\Data\Pricing\PriceBreakdown;
use App\Enums\PublicationStatus;
use App\Models\Category;
use App\Models\GalleryGroup;
use App\Models\Page;
use App\Models\Post;
use App\Models\Product;
use App\Models\SeoMetadata;
use App\Services\Media\MediaForLocale;
use App\Services\Pricing\ProductAvailability;
use App\Services\Pricing\StartingPrice;
use App\Services\Seo\SeoMetaResolver;
use App\ValueObjects\SeoTarget;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * The fields whose change counts as a new version of an address (SR-07): title, meta description, main text, pictures (a gallery
 * page's groups and photos too, spec 095), base currency price, stock state, structured data, questions and internal links. An exchange rate, a counter or an unrelated column
 * is not in it, so it never moves `lastmod` (SR-08).
 */
final readonly class ContentFingerprint
{
    public function __construct(private SeoMetaResolver $seo, private MediaForLocale $localized, private StartingPrice $prices, private ProductAvailability $availability) {}

    public function of(Model $model, string $locale): string
    {
        $row = $this->seo->row(SeoTarget::of($model), $locale);

        return $this->hash([$this->seoPart($row), match (true) {
            $model instanceof Product => $this->product($model, $locale),
            $model instanceof Category => $this->category($model, $locale),
            $model instanceof Page, $model instanceof Post => $this->article($model, $locale),
            default => throw new \InvalidArgumentException('No fingerprint for '.$model::class),
        }]);
    }

    /**
     * @param  array<int|string, mixed>  $parts
     */
    public function hash(array $parts): string
    {
        return hash('sha256', json_encode($parts, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));
    }

    /**
     * @return list<mixed>
     */
    public function seoPart(?SeoMetadata $row): array
    {
        return $row instanceof SeoMetadata ? [$row->meta_title, $row->meta_description, $row->og_media_id, $row->schema_override, $row->faq] : [];
    }

    /**
     * @return list<mixed>
     */
    private function product(Product $product, string $locale): array
    {
        $price = $this->prices->for($product);

        return [
            $product->translated('name', $locale), $product->translated('short_description', $locale), $product->translated('description', $locale),
            $this->media($product, 'gallery', $locale), $price?->unitNetMinor, $price instanceof PriceBreakdown ? $this->availability->isInStock($product) : null,
            DB::table('category_product')->where('product_id', $product->id)->orderBy('category_id')->pluck('category_id')->all(),
        ];
    }

    /**
     * @return list<mixed>
     */
    private function category(Category $category, string $locale): array
    {
        $links = $category->products()->with('translations')->where('status', PublicationStatus::Published)->orderBy('products.id')->get()
            ->map(static fn (Product $product): array => [$product->id, $product->translated('name', $locale)])->all();

        return [$category->translated('name', $locale), $category->translated('description', $locale), $this->media($category, 'cover', $locale), $links];
    }

    /**
     * @return list<mixed>
     */
    private function article(Page|Post $model, string $locale): array
    {
        $translation = $model->translation($locale);

        return [
            $translation?->getAttribute('title'), $translation?->getAttribute($model instanceof Page ? 'summary' : 'excerpt'),
            $translation?->getAttribute('content_blocks'), $model instanceof Page ? $this->gallery($model, $locale) : [],
        ];
    }

    /**
     * The visible gallery groups of a corporate page, in page order: name, then every photo's file and description in this language.
     *
     * @return list<array{mixed, list<array{int, string, mixed}>}>
     */
    private function gallery(Page $page, string $locale): array
    {
        if ($page->kind !== Page::KIND_CORPORATE) {
            return [];
        }

        return array_values(GalleryGroup::query()->where('page_id', $page->id)->where('is_visible', true)->orderBy('sort_order')->orderBy('id')
            ->with(['translations', 'media'])->get()
            ->map(fn (GalleryGroup $group): array => [$group->translatedOrDefault('name', $locale), array_values($this->localized->ordered($group->getMedia(GalleryGroup::PICTURES_COLLECTION), $locale)
                ->map(static fn ($media): array => [(int) $media->getKey(), (string) $media->file_name, $media->getCustomProperty('alt.'.$locale)])->all())])->all());
    }

    /**
     * @return list<array{int, string}>
     */
    private function media(Product|Category $model, string $collection, string $locale): array
    {
        return array_values($this->localized->ordered($model->getMedia($collection), $locale)
            ->map(static fn ($media): array => [(int) $media->getKey(), (string) $media->file_name])->all());
    }
}
