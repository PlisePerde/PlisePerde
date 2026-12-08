<?php

declare(strict_types=1);

namespace App\Services\Catalog;

use App\Enums\VariantStatus;
use App\Models\Option;
use App\Models\OptionGroup;
use App\Models\ProductOption;
use App\Models\ProductOptionGroup;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Collection;

/**
 * What the configuration wizard reads about a product: its option steps, the default of each group and the variant of a fabric.
 */
final class WizardCatalog
{
    /**
     * Every group of the product in order, each with the active values the product may use, their texts and pictures, read
     * with one query per table.
     *
     * @return list<array{group: OptionGroup, options: list<Option>}>
     */
    public function steps(int $productId): array
    {
        $links = ProductOptionGroup::query()->where('product_id', $productId)->whereIn('option_group_id', OptionGroup::query()->select('id')->where('is_active', true)->where('is_feature_only', false))->orderBy('sort_order')->orderBy('id')->with('group.translations')->get();
        $options = app(OfferedOptions::class)->of($productId)->groupBy('option_group_id');
        $steps = [];

        foreach ($links as $link) {
            if (! $link->group instanceof OptionGroup) {
                continue;
            }

            $steps[] = ['group' => $link->group, 'options' => array_values(($options->get($link->option_group_id) ?? collect())->all())];
        }

        return $steps;
    }

    /**
     * @return array<int, int> option group id => default option id
     */
    public function defaults(int $productId): array
    {
        return ProductOptionGroup::query()->where('product_id', $productId)->whereNotNull('default_option_id')->pluck('default_option_id', 'option_group_id')->all();
    }

    public function variantIdOfFabric(int $productId, int $fabricOptionId): ?int
    {
        $id = ProductVariant::query()->where('product_id', $productId)->where('fabric_option_id', $fabricOptionId)->value('id');

        return is_int($id) ? $id : null;
    }

    /**
     * @return Collection<int, ProductOption> the values the product may use
     */
    public function productOptions(int $productId): Collection
    {
        return ProductOption::query()->where('product_id', $productId)->where('is_active', true)->get();
    }

    /**
     * @return Collection<int, ProductVariant> the variants on sale, in their order
     */
    public function activeVariants(int $productId): Collection
    {
        return ProductVariant::query()->with('fabricOption.translations')->where('product_id', $productId)->where('status', VariantStatus::Active)->orderBy('sort_order')->orderBy('id')->get();
    }
}
