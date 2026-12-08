<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Lists;

use App\Filament\Resources\StockMovements\StockMovementResource;
use App\Filament\Support\ShopDayRange;
use App\Filament\Widgets\Lists\Support\ListGroupedChart;
use App\Settings\GeneralSettings;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Stock movements per shop day of the last weeks: how many added material (receipts, returns) and how many took it out
 * (production, corrections). The number of movements, not their quantities: the materials have different units.
 */
final class StockMovementsChartWidget extends ListGroupedChart
{
    protected static function listAllowed(): bool
    {
        return StockMovementResource::canViewAny();
    }

    public function getHeading(): string
    {
        return __('admin_dashboard.lists.stock.heading');
    }

    protected function emptyText(): string
    {
        return __('admin_dashboard.lists.stock.empty');
    }

    protected function chartType(): string
    {
        return 'bar';
    }

    protected function groups(): array
    {
        [$from, $to] = $this->listPeriod();
        [$start, $end] = ShopDayRange::bounds($from, $to);
        $timezone = app(GeneralSettings::class)->timezone;
        $in = [];
        $out = [];

        foreach (DB::table('inventory_movements')->whereBetween('occurred_at', [$start, $end])->where('delta_on_hand', '<>', 0)->get(['occurred_at', 'delta_on_hand']) as $movement) {
            $day = CarbonImmutable::parse((string) $movement->occurred_at, 'UTC')->setTimezone($timezone)->toDateString();

            if ((int) $movement->delta_on_hand > 0) {
                $in[$day] = ($in[$day] ?? 0) + 1;
            } else {
                $out[$day] = ($out[$day] ?? 0) + 1;
            }
        }

        if ($in === [] && $out === []) {
            return [];
        }

        $format = config()->string('regional.date_format');
        $received = [];
        $issued = [];

        for ($day = $from; $day->lte($to); $day = $day->addDay()) {
            $received[$day->format($format)] = $in[$day->toDateString()] ?? 0;
            $issued[$day->format($format)] = $out[$day->toDateString()] ?? 0;
        }

        return [(string) __('admin_dashboard.lists.stock.in') => $received, (string) __('admin_dashboard.lists.stock.out') => $issued];
    }
}
