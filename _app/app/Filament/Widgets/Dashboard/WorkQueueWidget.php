<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Dashboard;

use App\Filament\Support\WorkQueues;
use App\Filament\Widgets\Dashboard\Concerns\ShowsStatsFailure;
use App\Filament\Widgets\DashboardWidgetAccess;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * Every list waiting for the signed-in member in one place (admin-dashboard-widgets.md, D-01): the side menu can be folded,
 * and on a phone it is closed.
 */
final class WorkQueueWidget extends StatsOverviewWidget
{
    use ShowsStatsFailure;

    #[\Override]
    protected static ?int $sort = 0;

    #[\Override]
    protected int|string|array $columnSpan = 'full';

    #[\Override]
    protected ?string $pollingInterval = '60s.visible';

    public static function canView(): bool
    {
        return DashboardWidgetAccess::allows('View:WorkQueueWidget');
    }

    protected function getHeading(): string
    {
        return __('order_ops.work_queues.heading');
    }

    /**
     * @return list<Stat>
     */
    protected function getStats(): array
    {
        $stats = array_map(static fn (array $queue): Stat => Stat::make(__('order_ops.work_queues.'.$queue['key']), (string) $queue['count'])
            ->description(__('order_ops.work_queues.oldest', ['count' => $queue['oldest_days']]))->color($queue['color'])->url($queue['url']), app(WorkQueues::class)->waiting());

        return $stats === [] ? [Stat::make(__('order_ops.work_queues.none'), '0')->color('success')] : $stats;
    }
}
