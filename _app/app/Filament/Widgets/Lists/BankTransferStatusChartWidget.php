<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Lists;

use App\Filament\Resources\BankTransfers\BankTransferResource;
use App\Filament\Support\ShopDayRange;
use App\Filament\Widgets\Lists\Support\ListCategoryChart;
use Illuminate\Support\Facades\DB;

/**
 * Bank transfer payments of the last weeks by status as a doughnut. Counts only: no account, name or amount.
 */
final class BankTransferStatusChartWidget extends ListCategoryChart
{
    protected static function listAllowed(): bool
    {
        return BankTransferResource::canViewAny();
    }

    public function getHeading(): string
    {
        return __('admin_dashboard.lists.bank.heading');
    }

    protected function emptyText(): string
    {
        return __('admin_dashboard.lists.bank.empty');
    }

    protected function seriesLabel(): string
    {
        return __('admin_dashboard.lists.bank.series');
    }

    protected function chartType(): string
    {
        return 'doughnut';
    }

    protected function categories(): array
    {
        [$from, $to] = $this->listPeriod();
        [$start, $end] = ShopDayRange::bounds($from, $to);
        $counts = [];

        $rows = DB::table('bank_transfer_payments')->whereBetween('created_at', [$start, $end])
            ->selectRaw('status, count(*) as total')->groupBy('status')->orderByDesc('total')->orderBy('status')->get();

        foreach ($rows as $row) {
            $counts[(string) __('admin.bank_transfer.statuses.'.$row->status)] = (int) $row->total;
        }

        return $counts;
    }
}
