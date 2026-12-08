<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Lists;

use App\Enums\PurchaseOrderStatus;
use App\Filament\Resources\PurchaseOrders\PurchaseOrderResource;
use App\Filament\Support\ShopDayRange;
use App\Filament\Widgets\Lists\Support\ListCategoryChart;
use App\Services\Regions\BaseCurrency;
use Illuminate\Support\Facades\DB;

/**
 * The total of the purchase orders of the last weeks per supplier, in the base currency, the biggest ten. Money: only for those who may see prices.
 */
final class PurchaseSuppliersChartWidget extends ListCategoryChart
{
    protected static function listAllowed(): bool
    {
        return PurchaseOrderResource::canViewAny() && self::holdsPrices();
    }

    public function getHeading(): string
    {
        return __('admin_dashboard.lists.purchases.heading');
    }

    protected function emptyText(): string
    {
        return __('admin_dashboard.lists.purchases.empty');
    }

    protected function seriesLabel(): string
    {
        return __('admin_dashboard.lists.purchases.series');
    }

    protected function chartType(): string
    {
        return 'bar';
    }

    protected function horizontal(): bool
    {
        return true;
    }

    protected function currencyCode(): string
    {
        return app(BaseCurrency::class)->code();
    }

    protected function categories(): array
    {
        [$from, $to] = $this->listPeriod();
        [$start, $end] = ShopDayRange::bounds($from, $to);
        $rows = DB::table('purchase_orders as p')->join('suppliers as s', 's.id', '=', 'p.supplier_id')
            ->whereBetween('p.created_at', [$start, $end])->where('p.currency_code', $this->currencyCode())->where('p.status', '<>', PurchaseOrderStatus::Cancelled->value)
            ->groupBy('s.id', 's.name')->selectRaw('s.name as name, sum(p.total_minor) as total')->orderByDesc('total')->orderBy('s.name')->limit(config()->integer('dashboard.chart_bar_limit'))->get();
        $amounts = [];

        foreach ($rows as $row) {
            $amounts[(string) $row->name] = (int) $row->total;
        }

        return $amounts;
    }
}
