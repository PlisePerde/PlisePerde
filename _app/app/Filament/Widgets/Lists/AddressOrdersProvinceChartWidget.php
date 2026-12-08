<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Lists;

use App\Enums\OrderStatus;
use App\Filament\Pages\AddressReport;
use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Widgets\Lists\Support\ListCategoryChart;
use Illuminate\Support\Facades\DB;

/**
 * Sold orders by the province of their delivery address, the ten busiest. Counts only: no street, name or phone is read.
 */
final class AddressOrdersProvinceChartWidget extends ListCategoryChart
{
    protected static function listAllowed(): bool
    {
        return AddressReport::canAccess() && OrderResource::canViewAny();
    }

    public function getHeading(): string
    {
        return __('admin_dashboard.lists.address_orders.heading');
    }

    protected function emptyText(): string
    {
        return __('admin_dashboard.lists.address_orders.empty');
    }

    protected function seriesLabel(): string
    {
        return __('admin_dashboard.lists.address_orders.series');
    }

    protected function chartType(): string
    {
        return 'bar';
    }

    protected function horizontal(): bool
    {
        return true;
    }

    protected function categories(): array
    {
        $rows = DB::table('order_addresses as a')->join('orders as o', 'o.id', '=', 'a.order_id')->where('a.kind', 'shipping')->whereIn('o.status', OrderStatus::soldValues())
            ->groupBy('a.province_name')->selectRaw('a.province_name as province, count(*) as total')->orderByDesc('total')->orderBy('a.province_name')->limit(config()->integer('dashboard.chart_bar_limit'))->get();
        $counts = [];

        foreach ($rows as $row) {
            $counts[(string) $row->province] = (int) $row->total;
        }

        return $counts;
    }

    protected function cacheVariant(): string
    {
        return 'all';
    }
}
