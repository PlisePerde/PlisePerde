<?php

declare(strict_types=1);

namespace App\Filament\Resources\MessageLogs;

use App\Services\Messaging\MessageLogFigures;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * The delivery figures above the send log; each opens the list with the same filters (BH-03).
 */
final class MessageLogStats extends StatsOverviewWidget
{
    #[\Override]
    protected static bool $isDiscovered = false;

    public static function canView(): bool
    {
        return MessageLogResource::canViewAny();
    }

    /**
     * @return list<Stat>
     */
    protected function getStats(): array
    {
        $figures = app(MessageLogFigures::class);
        $stats = [];

        foreach ($figures->summary() as $period => $summary) {
            foreach ($summary['counts'] as $figure => $count) {
                $statuses = $figures->statuses($figure);
                $filters = ['period' => ['from' => $summary['from']]] + (count($statuses) === 1 ? ['status' => ['value' => $statuses[0]]] : []);
                $stat = Stat::make(__('order_ops.messages.periods.'.$period).' · '.__('order_ops.messages.figures.'.$figure), $count)
                    ->color($summary['trouble'] && ($figure === 'failed' || $figure === 'bounced') ? 'danger' : 'gray');
                // A figure made of several states has no single status filter to open.
                $stats[] = count($statuses) === 1 ? $stat->url(MessageLogResource::getUrl('index', ['filters' => $filters])) : $stat;
            }
        }

        return $stats;
    }
}
