<?php

declare(strict_types=1);

namespace App\Services\Production;

use App\Services\Localization\Locales;
use Illuminate\Support\Facades\DB;

/**
 * The variants and option groups a product offers, named in the default language, for the recipe trial form.
 */
final readonly class RecipeTrialChoices
{
    public function __construct(private Locales $locales) {}

    /**
     * @return array<int, string>
     */
    public function variants(int $productId): array
    {
        return DB::table('product_variants')->where('product_id', $productId)->where('status', 'active')->orderBy('sort_order')->orderBy('id')->pluck('sku_key', 'id')->map(static fn (mixed $sku): string => (string) $sku)->all();
    }

    /**
     * @return array<int, array{name: string, options: array<int, string>}> option group id => group
     */
    public function groups(int $productId): array
    {
        $locale = $this->locales->default()->code;
        $rows = DB::table('product_options as p')->join('options as o', 'o.id', '=', 'p.option_id')->join('option_groups as g', 'g.id', '=', 'p.option_group_id')
            ->leftJoin('option_translations as ot', static fn ($join) => $join->on('ot.option_id', '=', 'o.id')->where('ot.locale', $locale))
            ->leftJoin('option_group_translations as gt', static fn ($join) => $join->on('gt.option_group_id', '=', 'g.id')->where('gt.locale', $locale))
            ->where('p.product_id', $productId)->whereIn('p.is_active', [true])->orderBy('g.sort_order')->orderBy('p.sort_order')
            ->get(['g.id as group_id', 'g.code_key', 'gt.name as group_name', 'o.id as option_id', 'o.value_key', 'ot.name as option_name']);
        $groups = [];

        foreach ($rows as $row) {
            $groups[(int) $row->group_id]['name'] = (string) ($row->group_name ?? $row->code_key);
            $groups[(int) $row->group_id]['options'][(int) $row->option_id] = (string) ($row->option_name ?? $row->value_key);
        }

        return $groups;
    }
}
