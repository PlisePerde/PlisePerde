<?php

declare(strict_types=1);

namespace App\Services\Catalog\Publication;

use App\Data\Pricing\PriceRequest;
use App\Enums\VariantStatus;
use App\Models\OptionGroup;
use App\Models\Product;
use App\Models\ProductOptionGroup;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Collection;

/**
 * The configuration a visitor starts from: default size and the default value of every option group, once per active variant
 * (a made-to-measure variant is a fabric, so the fabric choice follows the variant).
 */
final class DefaultConfiguration
{
    /**
     * @return list<PriceRequest> one request per active variant; empty when the product has no active variant
     */
    public function requests(Product $product): array
    {
        $links = $this->groups($product);
        $variants = ProductVariant::query()->where('product_id', $product->id)->where('status', VariantStatus::Active)->orderBy('sort_order')->orderBy('id')->get();
        $requests = [];

        foreach ($variants as $variant) {
            $requests[] = new PriceRequest(
                $product->id,
                $variant->id,
                $product->measure('default_width_mm'),
                $product->measure('default_height_mm'),
                $this->optionIds($links, $variant),
                1,
            );
        }

        return $requests;
    }

    /**
     * @return Collection<int, ProductOptionGroup>
     */
    public function groups(Product $product): Collection
    {
        return ProductOptionGroup::query()->with('group.translations')->where('product_id', $product->id)
            ->whereNotIn('option_group_id', OptionGroup::query()->select('id')->where('is_feature_only', true))->orderBy('sort_order')->orderBy('id')->get();
    }

    /**
     * @param  Collection<int, ProductOptionGroup>  $links
     * @return list<int>
     */
    private function optionIds(Collection $links, ProductVariant $variant): array
    {
        $ids = [];

        foreach ($links as $link) {
            $chosen = $link->group?->code_key === OptionGroup::FABRIC_CODE && $variant->fabric_option_id !== null ? $variant->fabric_option_id : $link->default_option_id;

            if ($chosen !== null) {
                $ids[] = (int) $chosen;
            }
        }

        return $ids;
    }
}
