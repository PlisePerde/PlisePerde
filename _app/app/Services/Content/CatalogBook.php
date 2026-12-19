<?php

declare(strict_types=1);

namespace App\Services\Content;

use App\Data\Media\ResponsiveImage;
use App\Enums\PublicationStatus;
use App\Enums\VariantStatus;
use App\Models\CatalogPage;
use App\Models\CatalogSeries;
use App\Models\Category;
use App\Models\Option;
use App\Models\PageTranslation;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Slug;
use App\Services\Cart\FabricSamples;
use App\Services\Catalog\Colours\ColourLuminance;
use App\Services\Localization\ShopClock;
use App\Services\Localization\SizeFormatter;
use App\Services\Media\DefaultPictures;
use App\Services\Media\ResponsiveImages;
use App\Services\Routing\ContentUrl;
use App\Services\Store\SampleSets;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * A fabric catalogue as data (spec 112, ADR-0856): the series an editor put in order and, under each, the fabric of every published
 * product of its category. A fabric is never typed here: its name and colour come from the fabric record, its photo from that record or
 * the product, its sizes from the product, so the page, its Markdown mirror, its JSON-LD and its PDF cannot tell different things. A
 * series without a fabric is left out, and a catalogue without a series has no book.
 *
 * @phpstan-type Fabric array{number: string, name: string, label: string, hex: string, dark: bool, image: ResponsiveImage|null, crop: bool, mediaId: int|null}
 * @phpstan-type Series array{anchor: string, name: string, line: string|null, edge: string, image: ResponsiveImage|null, mediaId: int|null, width: string, height: string, samplePath: string|null, fabrics: list<Fabric>}
 * @phpstan-type Book array{title: string, path: string, url: string, pdfPath: string, pdfUrl: string, fabricCount: int, smallest: string, largest: string, drawn: bool, cover: ResponsiveImage|null, coverMediaId: int|null, updated: array{date: string, iso: string}|null, series: list<Series>}
 */
final readonly class CatalogBook
{
    public const string PDF_EXTENSION = '.pdf';

    public function __construct(
        private CatalogPages $catalogs,
        private ContentUrl $urls,
        private ResponsiveImages $images,
        private DefaultPictures $defaults,
        private SizeFormatter $sizes,
        private ShopClock $clock,
        private FabricSamples $samples,
        private SampleSets $sampleSets,
    ) {}

    /**
     * The book of a catalogue page in a language, or null while the page has no text or no fabric there.
     *
     * @return Book|null
     */
    public function for(CatalogPage $catalog, string $locale): ?array
    {
        $catalog->loadMissing(['page.translations', 'series.translations', 'series.category.translations', 'series.category.media']);
        $translation = $catalog->page?->translation($locale);
        $slug = Slug::query()->where('locale', $locale)->where('page_id', $catalog->page_id)->value('slug');

        if (! $translation instanceof PageTranslation || ! is_string($slug)) {
            return null;
        }

        $series = [];
        $products = [];
        $number = 0;

        foreach ($catalog->series as $row) {
            $shown = $this->products($row, $locale);
            $one = $shown->isEmpty() ? null : $this->series($row, $shown, $number, $locale);

            if ($one !== null) {
                $series[] = $one;
                $number += count($one['fabrics']);
                array_push($products, ...$shown->all());
            }
        }

        if ($series === []) {
            return null;
        }

        $cover = $this->catalogs->cover($catalog);
        $path = $this->urls->path($slug, $locale);
        $url = $this->urls->absolute($slug, $locale);
        $limits = collect($products);

        return [
            'title' => $translation->title,
            'path' => $path,
            'url' => $url,
            'pdfPath' => rtrim($path, '/').self::PDF_EXTENSION,
            'pdfUrl' => rtrim($url, '/').self::PDF_EXTENSION,
            'fabricCount' => $number,
            'smallest' => $this->sizes->centimetreSize((int) $limits->min('min_width_mm'), (int) $limits->min('min_height_mm'), $locale),
            'largest' => $this->sizes->centimetreSize((int) $limits->max('max_width_mm'), (int) $limits->max('max_height_mm'), $locale),
            // A fabric without a photo is drawn in its recorded colour, and the page says so.
            'drawn' => in_array(null, array_column(array_merge([], ...array_column($series, 'fabrics')), 'image'), true),
            'cover' => $this->images->for($cover),
            'coverMediaId' => $cover?->id,
            'updated' => $this->updated([$translation->updated_at, ...array_map(static fn (Product $product): ?CarbonInterface => $product->updated_at, $products)], $locale),
            'series' => $series,
        ];
    }

    /**
     * The hub's shelf: every catalogue card with its counts, the colours of its spine and its PDF.
     *
     * @return list<array<string, mixed>>
     */
    public function shelf(string $locale): array
    {
        $catalogs = $this->catalogs->published($locale)->keyBy('id');

        return array_map(function (array $card) use ($catalogs, $locale): array {
            $book = $this->for($catalogs->get($card['id']) ?? throw new \LogicException('A card without its catalogue.'), $locale);

            return $card + [
                'fabricCount' => $book['fabricCount'] ?? 0,
                'seriesNames' => array_column($book['series'] ?? [], 'name'),
                'spine' => array_column(array_merge([], ...array_column($book['series'] ?? [], 'fabrics')), 'hex'),
                'pdfPath' => $book['pdfPath'] ?? null,
                'pdfUrl' => $book['pdfUrl'] ?? null,
            ];
        }, $this->catalogs->cards($locale));
    }

    /**
     * @param  Collection<int, Product>  $products
     * @return Series|null
     */
    private function series(CatalogSeries $row, Collection $products, int $before, string $locale): ?array
    {
        $fabricOf = Option::query()->with(['translations', 'media', 'colours.translations'])->whereIn('source_product_id', $products->modelKeys())->where('is_active', true)->orderBy('id')->get()->unique('source_product_id')->keyBy('source_product_id');
        $fabrics = [];

        foreach ($products as $product) {
            $option = $fabricOf->get($product->id);
            $fabric = $option instanceof Option ? $this->fabric($option, $product, $before + count($fabrics) + 1, $locale) : null;

            if ($fabric !== null) {
                $fabrics[] = $fabric;
            }
        }

        $name = trim((string) $row->category?->translated('name', $locale));

        if ($fabrics === [] || $name === '') {
            return null;
        }

        $cover = $row->category?->getFirstMedia(Category::COVER_COLLECTION) ?? $this->defaults->category();

        return [
            'anchor' => 'series-'.$row->id,
            'name' => $name,
            'line' => $row->translations->firstWhere('locale', $locale)?->line,
            'edge' => $row->edge_key->value,
            'image' => $this->images->for($cover),
            'mediaId' => $cover?->id,
            'width' => $this->sizes->centimetreRange((int) $products->min('min_width_mm'), (int) $products->max('max_width_mm'), $locale),
            'height' => $this->sizes->centimetreRange((int) $products->min('min_height_mm'), (int) $products->max('max_height_mm'), $locale),
            'samplePath' => $this->samplePath(array_values($fabricOf->modelKeys()), $locale),
            'fabrics' => $fabrics,
        ];
    }

    /**
     * @return Fabric|null null while the fabric has no colour to name it by
     */
    private function fabric(Option $option, Product $product, int $number, string $locale): ?array
    {
        $colours = $option->colours->where('is_active', true);
        $names = $colours->map(static fn ($colour): string => trim((string) $colour->translated('name', $locale)))->filter()->unique();
        $hex = $colours->first()?->colour_hex;

        if ($names->isEmpty() || ! is_string($hex)) {
            return null;
        }

        // The fabric's own card photo is the cloth itself; a product photo shows a blind, so only its cloth is shown.
        $card = $option->getFirstMedia(Option::SWATCH_COLLECTION);
        $photo = $card ?? $product->getFirstMedia(Product::GALLERY_COLLECTION);
        $image = $this->images->for($photo);

        return [
            'number' => str_pad((string) $number, 2, '0', STR_PAD_LEFT),
            'name' => $names->implode(' / '),
            'label' => (string) ($product->translated('name', $locale) ?? $names->first()),
            'hex' => $hex,
            'dark' => ColourLuminance::isDark($hex),
            'image' => $image,
            'crop' => $image !== null && $card === null,
            'mediaId' => $image === null ? null : $photo?->id,
        ];
    }

    /**
     * The published products of the series' category that can be read in the language, in the catalogue order.
     *
     * @return Collection<int, Product>
     */
    private function products(CatalogSeries $row, string $locale): Collection
    {
        if ($row->category?->status !== PublicationStatus::Published) {
            return new Collection;
        }

        return Product::query()->with(['translations', 'media'])
            ->whereHas('categories', static fn (Builder $categories): Builder => $categories->whereKey($row->category_id))
            ->where('status', PublicationStatus::Published)
            ->orderBy('catalog_sort_key')->orderBy('id')->get()
            ->filter(static fn (Product $product): bool => $product->type->requiresDimensions() && $product->isPublishedIn($locale))->values();
    }

    /**
     * The address of the sample set that carries these fabrics, or null while none is offered.
     *
     * @param  list<int>  $fabricIds
     */
    private function samplePath(array $fabricIds, string $locale): ?string
    {
        if (! $this->samples->enabled()) {
            return null;
        }

        $setId = ProductVariant::query()->whereIn('fabric_option_id', $fabricIds)->where('status', VariantStatus::Active->value)
            ->whereIn('product_id', array_column($this->sampleSets->all($locale), 'id'))->orderBy('product_id')->value('product_id');

        return $setId === null ? null : (array_column($this->sampleSets->all($locale), 'path', 'id')[(int) $setId] ?? null);
    }

    /**
     * @param  list<CarbonInterface|null>  $moments
     * @return array{date: string, iso: string}|null
     */
    private function updated(array $moments, string $locale): ?array
    {
        $last = collect($moments)->filter()->max();

        return $last instanceof CarbonInterface ? ['date' => $this->clock->displayDate($last, $locale), 'iso' => $last->toIso8601String()] : null;
    }
}
