<?php

declare(strict_types=1);

namespace App\Services\Store;

use App\Models\Option;
use App\Models\OptionGroup;
use App\Models\Product;
use App\Services\Catalog\OfferedOptions;
use App\Services\Content\RichText;

/**
 * The fabrics a product is sold in with what is known about each (U-07). Every value comes from the fabric itself; a column
 * without any value is left out, and a table with nothing but names is not shown.
 */
final readonly class FabricComparison
{
    /**
     * @return array{columns: array<string, string>, rows: list<array<string, string>>}
     */
    public function for(Product $product, string $locale): array
    {
        $fabrics = app(OfferedOptions::class)->of($product->id)->filter(static fn (Option $option): bool => $option->group?->code_key === OptionGroup::FABRIC_CODE);

        $rows = array_values($fabrics->map(static fn (Option $fabric): array => [
            'fabric' => (string) ($fabric->translatedOrDefault('name', $locale) ?? $fabric->value_key),
            'composition' => (string) ($fabric->translated('composition', $locale) ?? ''),
            'light' => $fabric->light_transmission_key === null ? '' : (string) __('listing.light_labels.'.$fabric->light_transmission_key->value),
            'wet_area' => $fabric->is_wet_area_suitable ? (string) __('wizard_details.yes') : '',
            'care' => RichText::plain($fabric->translated('care_text', $locale)),
        ])->all());

        $titles = ['fabric' => 'fabric', 'composition' => 'composition', 'light' => 'light', 'wet_area' => 'wet_area', 'care' => 'care_text'];
        $filled = array_filter($titles, static fn (string $title, string $key): bool => $key === 'fabric' || array_any($rows, static fn (array $row): bool => $row[$key] !== ''), ARRAY_FILTER_USE_BOTH);

        return count($filled) < 2
            ? ['columns' => [], 'rows' => []]
            : ['columns' => array_map(static fn (string $title): string => (string) __('wizard_details.'.$title), $filled), 'rows' => $rows];
    }
}
