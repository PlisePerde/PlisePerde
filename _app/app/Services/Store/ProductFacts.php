<?php

declare(strict_types=1);

namespace App\Services\Store;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\Catalog\DefaultVariant;
use App\Services\Catalog\ProductMaterial;
use App\Services\Localization\SizeFormatter;
use App\Services\Pricing\ProductAvailability;
use Illuminate\Support\Facades\Lang;

/**
 * The short facts shown under the product pictures: where it is made, what it is made of, whether it can be bought now, the warranty
 * and the barcode. Each one comes from a field the panel already edits and is left out when that field is empty.
 */
final readonly class ProductFacts
{
    public function __construct(private ProductMaterial $materials, private ProductAvailability $availability, private ProductPageExtras $extras, private DefaultVariant $variants, private ProductParcel $parcels, private ProductFactSources $sources, private SizeFormatter $sizes) {}

    /**
     * @param  ProductVariant|null  $selected  the variant a feed link names; the page's offer uses the same one
     * @return list<array{key: string, label: string, value: string, page_label?: string, region?: string, items?: list<string>}>
     */
    public function for(Product $product, string $locale, ?ProductVariant $selected = null): array
    {
        $variant = $selected ?? $this->variants->of($product->id);
        $facts = [];

        if ($product->origin_country_code !== null && $product->origin_country_code !== '') {
            $facts[] = $this->row('origin', $this->countryName($product->origin_country_code, $locale), $product->origin_country_code);
        }

        $facts[] = $this->row('material', $this->materials->for($product, $locale, $variant));
        $facts[] = $this->row('availability', $this->stockLabel($product, $selected));
        $facts[] = $this->row('warranty', $this->extras->warranty($product));

        $parcel = $this->parcels->for($product, $selected);

        if ($parcel !== null) {
            $facts[] = $this->row('weight', $this->weight($parcel['weight_g'], $locale).($parcel['for_size'] === null ? '' : ' '.__('product_page.facts.at_size', ['size' => $this->sizes->centimetreSize($parcel['for_size']['width_mm'], $parcel['for_size']['height_mm'], $locale)], $locale)));
            $facts[] = $this->row('package', implode(' × ', array_map(fn (int $mm): string => $this->number($mm / 10, $locale), [$parcel['length_mm'], $parcel['width_mm'], $parcel['height_mm']])).' cm');
        }

        if ($variant instanceof ProductVariant) {
            $facts[] = $this->row('gtin', $variant->gtin);
            $facts[] = $this->row('mpn', $variant->mpn);
        }

        $facts[] = $this->row('hs_code', $this->tariffCode($product->hs_code));
        $tags = $this->sources->of($product->id, $locale)['tags'];
        $facts[] = $this->row('tags', implode(', ', $tags)) + ['items' => $tags];

        return array_values(array_filter($facts, static fn (array $fact): bool => $fact['value'] !== ''));
    }

    /**
     * A twelve digit tariff code is printed in its groups (6303.92.90.00.12); a shorter one stays as it was typed.
     */
    private function tariffCode(?string $code): string
    {
        $code = (string) $code;

        return preg_match('/^(\d{4})(\d{2})(\d{2})(\d{2})(\d{2})$/', $code, $groups) === 1
            ? implode('.', array_slice($groups, 1))
            : $code;
    }

    private function stockLabel(Product $product, ?ProductVariant $selected): string
    {
        if (! $this->availability->isInStock($product, $selected)) {
            return (string) __('product_page.facts.out_of_stock');
        }

        return (string) __($this->availability->isLowStock($product, $selected) ? 'product_page.facts.low_stock' : 'product_page.facts.in_stock');
    }

    /**
     * @param  string|null  $region  the country code of a fact that is a country, so the page can draw its flag
     * @return array{key: string, label: string, value: string, page_label?: string, region?: string, items?: list<string>}
     */
    private function row(string $key, ?string $value, ?string $region = null): array
    {
        $row = ['key' => $key, 'label' => (string) __('product_page.facts.'.$key), 'value' => trim((string) $value)];
        $short = 'product_page.facts_short.'.$key;

        if (Lang::has($short, fallback: false)) {
            $row['page_label'] = (string) __($short);
        }

        return $region === null ? $row : $row + ['region' => $region];
    }

    private function weight(int $grams, string $locale): string
    {
        return $grams < 1000 ? $this->number($grams, $locale).' g' : $this->number($grams / 1000, $locale, 2).' kg';
    }

    private function number(int|float $value, string $locale, int $decimals = 1): string
    {
        $formatter = new \NumberFormatter($locale, \NumberFormatter::DECIMAL);
        $formatter->setAttribute(\NumberFormatter::MAX_FRACTION_DIGITS, $decimals);

        return (string) $formatter->format($value);
    }

    /**
     * The country in the page's language from the ICU region names, so no table is read.
     */
    private function countryName(string $code, string $locale): string
    {
        $name = \Locale::getDisplayRegion('und-'.$code, $locale);

        return $name === false || $name === '' || $name === $code ? $code : $name;
    }
}
