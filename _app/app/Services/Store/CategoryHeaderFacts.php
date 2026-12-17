<?php

declare(strict_types=1);

namespace App\Services\Store;

use App\Enums\PublicationStatus;
use App\Models\Category;
use App\Services\Cart\FabricSamples;
use App\Services\Regions\BaseCurrency;
use App\Settings\ShippingSettings;

/**
 * The information chips of the category page header (page-header.md §3, type A): product count, production time taken from the
 * category's own products and the sample promise, which is only made when the settings really allow it (nothing is hard coded).
 */
final readonly class CategoryHeaderFacts
{
    public function __construct(private FabricSamples $samples, private ShippingSettings $shipping, private BaseCurrency $currency) {}

    /**
     * @return list<string>
     */
    public function chips(Category $category, int $productCount, string $locale): array
    {
        $chips = [trans_choice('page_header.chip_products', $productCount, ['count' => $productCount], $locale)];

        if (($days = $this->leadDays($category)) !== null) {
            $chips[] = (string) __('page_header.chip_production', ['days' => $days], $locale);
        }

        if (($sample = $this->sample()) !== null) {
            $chips[] = (string) __('page_header.'.$sample, [], $locale);
        }

        return $chips;
    }

    /**
     * "5" when every product takes the same time, "5–7" otherwise; null while no product states a lead time.
     */
    private function leadDays(Category $category): ?string
    {
        $range = $category->products()->where('status', PublicationStatus::Published)->whereNotNull('production_lead_days')
            ->toBase()->selectRaw('MIN(COALESCE(production_lead_days_min, production_lead_days)) as min_days, MAX(production_lead_days) as max_days')->first();
        $min = $range?->min_days;
        $max = $range?->max_days;

        if (! is_numeric($min) || ! is_numeric($max)) {
            return null;
        }

        return (int) $min === (int) $max ? (string) (int) $min : (int) $min.'–'.(int) $max;
    }

    /**
     * Free only when both the sample and its envelope cost nothing; a paid envelope is announced as "shipping cost only".
     */
    private function sample(): ?string
    {
        if (! $this->samples->enabled() || $this->samples->feeMinor() !== 0) {
            return null;
        }

        $envelope = $this->shipping->sample_shipping_free ? 0 : ($this->shipping->sample_envelope_fees[$this->currency->code()] ?? null);

        if ($envelope === null) {
            return null;
        }

        return (int) $envelope === 0 ? 'chip_sample_free' : 'chip_sample_shipping';
    }
}
