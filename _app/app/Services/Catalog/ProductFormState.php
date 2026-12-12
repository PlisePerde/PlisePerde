<?php

declare(strict_types=1);

namespace App\Services\Catalog;

use App\Actions\Catalog\SaveProduct;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductPackaging;
use App\Services\Catalog\Colours\ColourAssignments;
use App\Services\Localization\TranslationWriter;
use Illuminate\Contracts\Support\Arrayable;

/**
 * The values of the product form that are not product columns: read from the submitted state for SaveProduct, and put
 * into the edit form.
 */
final readonly class ProductFormState
{
    public function __construct(private TranslationWriter $translations, private ProductTags $tags, private ColourAssignments $colours) {}

    /**
     * The values of the product form that are not product columns, taken from the raw form state.
     *
     * The rich-text fields are not read from the raw state (it holds the editor document); they come from the checked
     * form data, where they are already cleaned HTML.
     *
     * @param  array<string, mixed>|Arrayable<string, mixed>  $rawState
     * @param  array<string, mixed>  $checkedTranslations
     * @return array{translations: array<string, array<string, mixed>>, category_ids: list<int>, primary_category_id: ?int, packaging: ?array<string, int>, tags: array<string, list<string>>, colour_ids: list<int>, colour_series_id: ?int}
     */
    public function read(array|Arrayable $rawState, array $checkedTranslations = []): array
    {
        $translations = data_get($rawState, 'translations');
        $primary = data_get($rawState, 'primary_category_id');
        $series = data_get($rawState, 'colour_series_id');
        $translations = is_array($translations) ? $translations : [];

        foreach ($translations as $locale => $row) {
            foreach (SaveProduct::TRANSLATED_FIELDS as $field) {
                if (is_array($checkedTranslations[$locale] ?? null) && array_key_exists($field, $checkedTranslations[$locale])) {
                    $row[$field] = $checkedTranslations[$locale][$field];
                }
            }

            $translations[$locale] = $row;
        }

        return [
            'translations' => $translations,
            'category_ids' => array_values(array_map(intval(...), (array) data_get($rawState, 'category_ids', []))),
            'primary_category_id' => is_numeric($primary) ? (int) $primary : null,
            'packaging' => $this->packagingInput((array) data_get($rawState, 'packaging', [])),
            'tags' => array_map(static fn (mixed $row): array => array_values(array_map(strval(...), (array) (is_array($row) ? ($row['tags'] ?? []) : []))), $translations),
            'colour_ids' => array_values(array_map(intval(...), (array) data_get($rawState, 'colour_ids', []))),
            'colour_series_id' => is_numeric($series) ? (int) $series : null,
        ];
    }

    /**
     * The form values that are not product columns, for filling the edit form.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function fill(Product $product, array $data): array
    {
        $primary = $product->categories()->wherePivot('is_primary', 1)->first();
        $packaging = ProductPackaging::query()->where('product_id', $product->id)->first();

        return [
            ...$data,
            'category_ids' => $product->categories()->get()->map(static fn (Category $category): int => $category->id)->all(),
            'primary_category_id' => $primary?->id,
            'packaging' => $packaging instanceof ProductPackaging
                ? ['section_width_mm' => $packaging->section_width_mm, 'section_height_mm' => $packaging->section_height_mm, 'base_weight_g' => $packaging->base_weight_g, 'weight_per_m2_g' => $packaging->weight_per_m2_g]
                : [],
            'colour_ids' => $this->colours->idsOfProduct($product),
            'colour_series_id' => $this->colours->seriesOf($product),
            'translations' => $this->withTags($this->translations->read($product, SaveProduct::TRANSLATED_FIELDS, true), $this->tags->byLocale($product->id)),
        ];
    }

    /**
     * @param  array<string, mixed>  $state
     * @return array<string, int>|null
     */
    private function packagingInput(array $state): ?array
    {
        $width = $state['section_width_mm'] ?? null;
        $height = $state['section_height_mm'] ?? null;

        if (! is_numeric($width) || ! is_numeric($height) || (int) $width <= 0 || (int) $height <= 0) {
            return null;
        }

        return [
            'section_width_mm' => (int) $width,
            'section_height_mm' => (int) $height,
            'base_weight_g' => max(0, (int) ($state['base_weight_g'] ?? 0)),
            'weight_per_m2_g' => max(0, (int) ($state['weight_per_m2_g'] ?? 0)),
        ];
    }

    /**
     * Puts each language's tags into its tab of the form.
     *
     * @param  array<string, array<string, mixed>>  $translations
     * @param  array<string, list<string>>  $tags
     * @return array<string, array<string, mixed>>
     */
    private function withTags(array $translations, array $tags): array
    {
        foreach ($translations as $locale => $row) {
            $translations[$locale] = [...$row, 'tags' => $tags[$locale] ?? []];
        }

        return $translations;
    }
}
