<?php

declare(strict_types=1);

namespace App\Filament\Resources\StockAlerts\Pages;

use App\Filament\Resources\StockAlerts\StockAlertResource;
use App\Settings\AutomationSettings;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

final class ListStockAlerts extends ListRecords
{
    #[\Override]
    protected static string $resource = StockAlertResource::class;

    /**
     * New alerts need the low-stock automation switch (STK-37); the list says so while it is off (46.6).
     */
    #[\Override]
    public function getSubheading(): ?string
    {
        return app(AutomationSettings::class)->low_stock_enabled === true ? null : (string) __('alert_tabs.automation_off');
    }

    /**
     * A seen alert is still true until the stock recovers, so the list opens on everything unresolved.
     *
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        return [
            'unresolved' => Tab::make(__('alert_tabs.unresolved'))->modifyQueryUsing(static fn (Builder $query): Builder => $query->whereIn('status', ['open', 'seen'])),
            'all' => Tab::make(__('alert_tabs.all')),
        ];
    }
}
