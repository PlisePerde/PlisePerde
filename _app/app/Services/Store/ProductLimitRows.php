<?php

declare(strict_types=1);

namespace App\Services\Store;

use App\Models\Option;
use App\Models\Product;
use App\Models\ProductDimensionLimit;
use App\Services\Localization\SizeFormatter;
use App\Settings\GeneralSettings;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * The specification rows that come from limits and dates the panel already edits: the size limits of a single option (and its
 * largest area), the zones the product is not sold in, and when it was published and last changed. Empty ones are left out.
 */
final readonly class ProductLimitRows
{
    private const int SQUARE_MILLIMETRES_PER_SQUARE_METRE = 1_000_000;

    public function __construct(private SizeFormatter $sizes, private GeneralSettings $general) {}

    /**
     * @return array<string, string> label => value
     */
    public function for(Product $product, string $locale): array
    {
        return [...$this->optionLimits($product, $locale), ...$this->closedZones($product, $locale), ...$this->dates($product, $locale)];
    }

    /**
     * @return array<string, string>
     */
    private function optionLimits(Product $product, string $locale): array
    {
        $rows = [];
        $limits = ProductDimensionLimit::query()->where('product_id', $product->id)->orderBy('id')->get();
        $options = Option::query()->whereIn('id', $limits->pluck('option_id'))->get()->keyBy('id');

        foreach ($limits as $limit) {
            $name = $options->get($limit->option_id)?->translated('name', $locale);
            $value = $this->limitText($limit, $locale);

            if (is_string($name) && $name !== '' && $value !== '') {
                $rows[(string) __('store.specs.option_limit', ['option' => $name], $locale)] = $value;
            }
        }

        return $rows;
    }

    private function limitText(ProductDimensionLimit $limit, string $locale): string
    {
        $parts = [];

        if ($limit->min_width_mm !== null && $limit->max_width_mm !== null) {
            $parts[] = __('store.specs.width', [], $locale).' '.$this->sizes->centimetreRange($limit->min_width_mm, $limit->max_width_mm, $locale);
        }

        if ($limit->min_height_mm !== null && $limit->max_height_mm !== null) {
            $parts[] = __('store.specs.height', [], $locale).' '.$this->sizes->centimetreRange($limit->min_height_mm, $limit->max_height_mm, $locale);
        }

        if ($limit->max_area_mm2 !== null) {
            $formatter = new \NumberFormatter($locale, \NumberFormatter::DECIMAL);
            $formatter->setAttribute(\NumberFormatter::MAX_FRACTION_DIGITS, 2);
            $parts[] = __('store.specs.max_area', [], $locale).' '.$formatter->format($limit->max_area_mm2 / self::SQUARE_MILLIMETRES_PER_SQUARE_METRE).' m²';
        }

        return implode(' · ', $parts);
    }

    /**
     * @return array<string, string>
     */
    private function closedZones(Product $product, string $locale): array
    {
        $names = DB::table('product_zone_exclusions')
            ->join('zones', 'zones.id', '=', 'product_zone_exclusions.zone_id')
            ->leftJoin('zone_translations', static fn ($join) => $join->on('zone_translations.zone_id', '=', 'zones.id')->where('zone_translations.locale', $locale))
            ->where('product_zone_exclusions.product_id', $product->id)
            ->orderBy('zones.sort_order')->orderBy('zones.id')
            ->get(['zones.code_key', 'zone_translations.name'])
            ->map(static fn (object $zone): string => (string) ($zone->name ?? $zone->code_key))
            ->all();

        return $names === [] ? [] : [(string) __('store.specs.closed_zones', [], $locale) => implode(', ', $names)];
    }

    /**
     * @return array<string, string>
     */
    private function dates(Product $product, string $locale): array
    {
        $rows = [];

        foreach (['published' => $product->published_at, 'updated' => $product->updated_at] as $key => $moment) {
            if ($moment !== null) {
                $shown = Carbon::parse($moment, 'UTC')->setTimezone($this->general->timezone);
                $shown->locale($locale);
                $rows[(string) __('store.specs.'.$key, [], $locale)] = $shown->isoFormat('LL');
            }
        }

        return $rows;
    }
}
