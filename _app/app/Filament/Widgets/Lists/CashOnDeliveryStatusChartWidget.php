<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Lists;

use App\Filament\Resources\CashOnDelivery\CashOnDeliveryResource;
use App\Filament\Widgets\Lists\Support\ListCategoryChart;
use Illuminate\Database\Eloquent\Builder;

/**
 * Where the cash-on-delivery orders stand right now: waiting for confirmation, parcels waiting for their cash, refused parcels.
 * The same queues as the tabs of the list, as counts.
 */
final class CashOnDeliveryStatusChartWidget extends ListCategoryChart
{
    protected static function listAllowed(): bool
    {
        return CashOnDeliveryResource::canViewAny();
    }

    public function getHeading(): string
    {
        return __('admin_dashboard.lists.cod.heading');
    }

    protected function emptyText(): string
    {
        return __('admin_dashboard.lists.cod.empty');
    }

    protected function seriesLabel(): string
    {
        return __('admin_dashboard.lists.cod.series');
    }

    protected function chartType(): string
    {
        return 'bar';
    }

    protected function cacheVariant(): string
    {
        return 'now';
    }

    protected function categories(): array
    {
        $queues = [
            'confirm' => CashOnDeliveryResource::waitingConfirmation(...),
            'collect' => CashOnDeliveryResource::waitingCollection(...),
            'refused' => static fn (Builder $query): Builder => $query->whereHas('cashRefusals'),
        ];
        $counts = [];

        foreach ($queues as $name => $narrow) {
            $counts[(string) __('cod_tabs.'.$name)] = $narrow(CashOnDeliveryResource::getEloquentQuery())->count();
        }

        return $counts;
    }
}
