<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Lists;

use App\Filament\Pages\AddressReport;
use App\Filament\Resources\Customers\CustomerResource;
use App\Filament\Widgets\Lists\Support\ListCategoryChart;
use Illuminate\Support\Facades\DB;

/**
 * Customers by the province of their default delivery address, the ten busiest. Counts only: no street, name or phone is read.
 */
final class AddressCustomersProvinceChartWidget extends ListCategoryChart
{
    protected static function listAllowed(): bool
    {
        return AddressReport::canAccess() && CustomerResource::canViewAny();
    }

    public function getHeading(): string
    {
        return __('admin_dashboard.lists.address_customers.heading');
    }

    protected function emptyText(): string
    {
        return __('admin_dashboard.lists.address_customers.empty');
    }

    protected function seriesLabel(): string
    {
        return __('admin_dashboard.lists.address_customers.series');
    }

    protected function chartType(): string
    {
        return 'bar';
    }

    protected function horizontal(): bool
    {
        return true;
    }

    protected function cacheVariant(): string
    {
        return 'all';
    }

    protected function categories(): array
    {
        $rows = DB::table('customer_addresses as a')->join('provinces as p', 'p.id', '=', 'a.province_id')->whereNotNull('a.default_shipping_key')
            ->groupBy('p.id', 'p.name')->selectRaw('p.name as province, count(distinct a.user_id) as total')->orderByDesc('total')->orderBy('p.name')->limit(config()->integer('dashboard.chart_bar_limit'))->get();
        $counts = [];

        foreach ($rows as $row) {
            $counts[(string) $row->province] = (int) $row->total;
        }

        return $counts;
    }
}
