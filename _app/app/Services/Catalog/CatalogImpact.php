<?php

declare(strict_types=1);

namespace App\Services\Catalog;

use App\Enums\PublicationStatus;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * How much of the shop a catalogue change touches, so it is said before saving.
 */
final class CatalogImpact
{
    /**
     * @return array{products: int, children: int, menus: int}
     */
    public function category(int $categoryId): array
    {
        return [
            'products' => DB::table('category_product as cp')->join('products as p', 'p.id', '=', 'cp.product_id')->where('cp.category_id', $categoryId)->where('p.status', PublicationStatus::Published->value)->count(),
            'children' => DB::table('categories')->where('parent_id', $categoryId)->count(),
            'menus' => DB::table('menu_items')->where('category_id', $categoryId)->count(),
        ];
    }

    /**
     * Published products that offer a value, and those that start with it chosen.
     *
     * @return array{products: int, defaults: int}
     */
    public function optionValue(int $optionId): array
    {
        return [
            'products' => $this->published(DB::table('product_options as po')->where('po.option_id', $optionId)->where('po.is_active', true), 'po.product_id'),
            'defaults' => $this->published(DB::table('product_option_groups as po')->where('po.default_option_id', $optionId), 'po.product_id'),
        ];
    }

    /**
     * Products offering any value of the group, as a sub-select for the group list.
     */
    public static function groupUsage(): Builder
    {
        return DB::table('product_option_groups')->selectRaw('count(*)')->whereColumn('product_option_groups.option_group_id', 'option_groups.id');
    }

    /**
     * Products offering one value, as a sub-select for the value list.
     */
    public static function valueUsage(): Builder
    {
        return DB::table('product_options')->selectRaw('count(*)')->whereColumn('product_options.option_id', 'options.id')->where('product_options.is_active', true);
    }

    private function published(Builder $links, string $productColumn): int
    {
        return $links->join('products as p', 'p.id', '=', $productColumn)->where('p.status', PublicationStatus::Published->value)->distinct()->count($productColumn);
    }
}
