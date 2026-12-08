<?php

declare(strict_types=1);

namespace App\Filament\Resources\FxRates\Widgets;

use App\Filament\Resources\FxRates\FxRateResource;
use App\Models\FxRate;
use App\Services\Regions\CurrentFxRates;
use App\Services\Regions\FxRateFigure;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * The rate in use for every currency sold in, its age and whether checkout is open with it (DD-03).
 */
final class CurrentFxRatesWidget extends StatsOverviewWidget
{
    #[\Override]
    protected static bool $isDiscovered = false;

    public static function canView(): bool
    {
        return FxRateResource::canViewAny();
    }

    /**
     * @return list<Stat>
     */
    protected function getStats(): array
    {
        abort_unless(self::canView(), 403);

        return array_map(static function (array $row): Stat {
            $state = (string) __($row['checkout_open'] ? 'order_ops.fx.open' : 'order_ops.fx.closed');
            $age = $row['age_hours'] === null ? '' : ' '.__('order_ops.fx.age', ['hours' => $row['age_hours']]);

            return Stat::make($row['currency'], $row['rate'] instanceof FxRate ? FxRateFigure::format($row['rate']) : (string) __('order_ops.fx.none'))
                ->description($state.$age)->color($row['checkout_open'] ? 'success' : 'danger');
        }, app(CurrentFxRates::class)->all());
    }
}
