<?php

declare(strict_types=1);

namespace App\Services\Seo\Mirror;

use App\Models\Product;
use Illuminate\Support\Facades\DB;

/**
 * The finite choices a product offers (fabric, colour, mechanism…) with their names in one language, in the wizard's order.
 */
final class ProductOptionList
{
    /**
     * @return array<string, list<string>> group name => value names
     */
    public function of(Product $product, string $locale): array
    {
        $rows = DB::table('product_options as po')
            ->join('options as o', 'o.id', '=', 'po.option_id')
            ->join('option_groups as g', 'g.id', '=', 'po.option_group_id')
            ->join('option_translations as ot', static fn ($join) => $join->on('ot.option_id', '=', 'o.id')->where('ot.locale', $locale))
            ->join('option_group_translations as gt', static fn ($join) => $join->on('gt.option_group_id', '=', 'g.id')->where('gt.locale', $locale))
            ->where('po.product_id', $product->id)->where('po.is_active', true)->where('o.is_active', true)->where('g.is_active', true)
            ->orderBy('g.sort_order')->orderBy('g.id')->orderBy('po.sort_order')->orderBy('o.id')
            ->get(['gt.name as group_name', 'ot.name as option_name']);
        $groups = [];

        foreach ($rows as $row) {
            $groups[(string) $row->group_name][] = (string) $row->option_name;
        }

        return $groups;
    }
}
