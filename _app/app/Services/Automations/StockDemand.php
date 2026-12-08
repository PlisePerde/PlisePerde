<?php

declare(strict_types=1);

namespace App\Services\Automations;

use App\Models\BackInStockSubscription;
use App\Services\Localization\Locales;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * The confirmed, still waiting subscriptions added up per product and variant. The groups are read as a table of their own,
 * so sorting and paging work on them on both database engines.
 */
final readonly class StockDemand
{
    public function __construct(private Locales $locales) {}

    /**
     * @return Builder<BackInStockSubscription>
     */
    public function query(): Builder
    {
        $groups = DB::table('back_in_stock_subscriptions')->where('status', 'active')->groupBy('product_id', 'variant_id')
            ->selectRaw('min(id) as id, product_id, variant_id, count(*) as waiting, min(created_at) as oldest');
        $query = BackInStockSubscription::query()->fromSub($groups, 'back_in_stock_subscriptions')->select('back_in_stock_subscriptions.*');
        $query->addSelect([
            'product_name' => DB::table('product_translations')->select('name')->whereColumn('product_translations.product_id', 'back_in_stock_subscriptions.product_id')->where('locale', $this->locales->default()->code)->limit(1),
            'sku_key' => DB::table('product_variants')->select('sku_key')->whereColumn('product_variants.id', 'back_in_stock_subscriptions.variant_id')->limit(1),
        ]);

        return $query;
    }
}
