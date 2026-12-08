<?php

declare(strict_types=1);

namespace App\Filament\Resources\Orders\Pages;

use App\Filament\Concerns\HasSavedViews;
use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Resources\Orders\Tables\OrderListViews;
use App\Filament\Widgets\Lists\OrdersAmountChartWidget;
use App\Filament\Widgets\Lists\OrdersDailyChartWidget;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;

final class ListOrders extends ListRecords
{
    #[\Override]
    protected static string $resource = OrderResource::class;

    use HasSavedViews;

    protected function getHeaderActions(): array
    {
        return [$this->savedViewActions()];
    }

    /**
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        return OrderListViews::tabs();
    }

    /**
     * @return array<class-string>
     */
    protected function getHeaderWidgets(): array
    {
        return [OrdersDailyChartWidget::class, OrdersAmountChartWidget::class];
    }
}
