<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Dashboard;

use App\Enums\OrderStatus;
use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Widgets\Dashboard\Concerns\ShowsStatsFailure;
use App\Filament\Widgets\DashboardWidgetAccess;
use App\Services\Orders\PendingCancellations;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\DB;

/**
 * W2: how many orders wait for the next step, one count per status (admin-dashboard-widgets.md §6.3, K-05). Only counts are read:
 * no amount, name or phone number, so the workshop may see it too.
 */
final class PendingOrdersWidget extends StatsOverviewWidget
{
    use ShowsStatsFailure;

    /** Statuses counted one by one with the colour of their card. */
    private const array CARDS = [
        'placed' => 'warning',
        'in_production' => 'primary',
        'quality_check' => 'info',
        'packed' => 'success',
        'pending_payment' => 'gray',
    ];

    #[\Override]
    protected static ?int $sort = 3;

    #[\Override]
    protected ?string $pollingInterval = '60s.visible';

    public static function canView(): bool
    {
        return DashboardWidgetAccess::allows('View:PendingOrdersWidget');
    }

    protected function getHeading(): string
    {
        return __('admin_dashboard.orders.heading');
    }

    /**
     * @return list<Stat>
     */
    protected function getStats(): array
    {
        $counts = DB::table('orders')->whereIn('status', array_keys(self::CARDS))->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $requests = DB::table('orders')->whereIn('id', PendingCancellations::orderIds())->count();
        $linked = OrderResource::canViewAny();
        $stats = [];

        foreach (self::CARDS as $status => $color) {
            $stats[] = Stat::make(__('admin_dashboard.orders.'.$status), (string) (int) ($counts[$status] ?? 0))
                ->color($color)
                ->url($linked ? OrderResource::getUrl('index', ['filters' => ['status' => ['value' => OrderStatus::from($status)->value]]]) : null);
        }

        $stats[] = Stat::make(__('admin_dashboard.orders.cancellation_requests'), (string) $requests)
            ->color($requests > 0 ? 'danger' : 'gray')
            ->url($linked ? OrderResource::getUrl('index', ['filters' => ['pending_cancellation' => ['isActive' => 1]]]) : null);

        return $stats;
    }
}
