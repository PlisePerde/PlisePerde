<?php

declare(strict_types=1);

namespace App\Filament\Resources\ProductionCapacities\Pages;

use App\Filament\Resources\ProductionCapacities\Actions\NewWeekAction;
use App\Filament\Resources\ProductionCapacities\ProductionCapacityResource;
use App\Services\Localization\ShopClock;
use App\Services\Production\CapacityWeek;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

final class ListProductionCapacities extends ListRecords
{
    #[\Override]
    protected static string $resource = ProductionCapacityResource::class;

    /**
     * A weekday without a row in force is silently a day off, and it never shows in the list.
     */
    #[\Override]
    public function getSubheading(): ?string
    {
        $missing = array_map(static fn (int $day): string => (string) __('admin.calendar.weekdays.'.$day), app(CapacityWeek::class)->missingDays(config()->string('production.default_capacity_key')));

        return $missing === [] ? null : (string) __('order_ops.calendar.missing_days', ['days' => implode(', ', $missing)]);
    }

    /**
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        $today = app(ShopClock::class)->today();

        return [
            'current' => Tab::make(__('order_ops.calendar.tabs.current'))->modifyQueryUsing(static fn (Builder $query): Builder => $query->tap(static fn (Builder $rows) => $rows->getQuery()
                ->where('valid_from', '<=', $today)->where(static fn ($until) => $until->whereNull('valid_until')->orWhere('valid_until', '>=', $today)))),
            'future' => Tab::make(__('order_ops.calendar.tabs.future'))->modifyQueryUsing(static fn (Builder $query): Builder => $query->tap(static fn (Builder $rows) => $rows->getQuery()->where('valid_from', '>', $today))),
            'past' => Tab::make(__('order_ops.calendar.tabs.past'))->modifyQueryUsing(static fn (Builder $query): Builder => $query->tap(static fn (Builder $rows) => $rows->getQuery()->where('valid_until', '<', $today))),
            'all' => Tab::make(__('order_ops.calendar.tabs.all')),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [CreateAction::make(), NewWeekAction::make()];
    }
}
