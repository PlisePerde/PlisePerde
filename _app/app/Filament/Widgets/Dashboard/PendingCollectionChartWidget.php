<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Dashboard;

use App\Enums\BankTransferStatus;
use App\Filament\Widgets\Dashboard\Support\DashboardCategoryChart;
use App\Filament\Widgets\DashboardWidgetAccess;
use App\Services\Regions\BaseCurrency;
use Illuminate\Support\Facades\DB;

/**
 * Bank transfers that are still open (waiting for the customer, waiting for a reviewer) as an amount per status, in the base currency
 * only: amounts of another currency are never added to it (ADR-0009). Whole minor units; the axis and tooltip divide them in the browser.
 */
final class PendingCollectionChartWidget extends DashboardCategoryChart
{
    #[\Override]
    protected static ?int $sort = 24;

    public static function canView(): bool
    {
        return DashboardWidgetAccess::allows('View:PendingCollectionChartWidget', 'view_prices');
    }

    public function getHeading(): string
    {
        return __('admin_dashboard.charts.pending_collection.heading');
    }

    protected function emptyText(): string
    {
        return __('admin_dashboard.charts.pending_collection.empty');
    }

    protected function seriesLabel(): string
    {
        return __('admin_dashboard.charts.pending_collection.series');
    }

    protected function chartType(): string
    {
        return 'bar';
    }

    protected function currencyCode(): string
    {
        return app(BaseCurrency::class)->code();
    }

    protected function categories(): array
    {
        $open = array_map(static fn (BankTransferStatus $status): string => $status->value, array_filter(BankTransferStatus::cases(), static fn (BankTransferStatus $status): bool => $status->isOpen()));
        $amounts = [];

        $rows = DB::table('bank_transfer_payments')->where('currency_code', $this->currencyCode())->whereIn('status', $open)
            ->selectRaw('status, sum(amount_minor) as total')->groupBy('status')->orderByDesc('total')->orderBy('status')->get();

        foreach ($rows as $row) {
            $amounts[(string) __('admin.bank_transfer.statuses.'.$row->status)] = (int) $row->total;
        }

        return $amounts;
    }
}
