<?php

declare(strict_types=1);

namespace App\Services\Catalog;

use App\Enums\PublicationStatus;
use App\Models\Page;
use App\Models\Product;
use App\Services\Content\PageEditor;
use App\Services\Localization\Locales;
use App\Services\Localization\TurkishText;

/**
 * The choices of the product form's "shown with this product" fields (U-09).
 */
final readonly class ProductCurationOptions
{
    public const int MAX_PICKS = 8;

    private const int RESULTS = 50;

    public function __construct(private Locales $locales, private TurkishText $text) {}

    /**
     * @return array<int, string> product id => name, matched without minding case in the shop's own language
     */
    public function search(string $search, ?int $except): array
    {
        $locale = $this->locales->default()->code;
        $term = '%'.addcslashes($this->text->fold($search, $locale), '%_\\').'%';
        $ids = Product::query()->whereKeyNot($except ?? 0)->whereHas('translations', static fn ($translations) => $translations->where('locale', $locale)->where('name_folded', 'like', $term))
            ->orderByDesc('id')->limit(self::RESULTS)->pluck('id')->all();

        return $this->labels(array_values(array_map(intval(...), $ids)));
    }

    /**
     * @param  list<int>  $ids
     * @return array<int, string>
     */
    public function labels(array $ids): array
    {
        $locale = $this->locales->default()->code;

        return Product::query()->with('translations')->whereIn('id', $ids)->get()
            ->mapWithKeys(static fn (Product $product): array => [$product->id => (string) ($product->translated('name', $locale) ?? $product->public_id)])->all();
    }

    /**
     * @return array<int, string> page id => title of the published guide pages
     */
    public function guides(): array
    {
        $locale = $this->locales->default()->code;

        return Page::query()->with('translations')->where('status', PublicationStatus::Published)->whereIn('kind', PageEditor::BYLINE_KINDS)->orderBy('id')->get()
            ->mapWithKeys(static fn (Page $page): array => [$page->id => (string) ($page->translation($locale)?->getAttribute('title') ?? '#'.$page->id)])->all();
    }
}
