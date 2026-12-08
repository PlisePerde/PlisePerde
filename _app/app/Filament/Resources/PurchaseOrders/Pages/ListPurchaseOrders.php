<?php

declare(strict_types=1);

namespace App\Filament\Resources\PurchaseOrders\Pages;

use App\Filament\Resources\PurchaseOrders\Actions\ReceiveWithoutOrderAction;
use App\Filament\Resources\PurchaseOrders\PurchaseOrderResource;
use App\Filament\Widgets\Lists\PurchaseSuppliersChartWidget;
use App\Services\Purchasing\PurchaseDeliveryWatch;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

final class ListPurchaseOrders extends ListRecords
{
    #[\Override]
    protected static string $resource = PurchaseOrderResource::class;

    /**
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        $watch = app(PurchaseDeliveryWatch::class);

        return [
            'all' => Tab::make(__('order_ops.purchase.tabs.all')),
            'overdue' => Tab::make(__('order_ops.purchase.tabs.overdue'))->modifyQueryUsing(static fn (Builder $query): Builder => $query->tap(static fn (Builder $orders) => $watch->overdue($orders->getQuery()))),
            'this_week' => Tab::make(__('order_ops.purchase.tabs.this_week'))->modifyQueryUsing(static fn (Builder $query): Builder => $query->tap(static fn (Builder $orders) => $watch->dueThisWeek($orders->getQuery()))),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [PurchaseOrderResource::createOrderAction(), ReceiveWithoutOrderAction::make()];
    }

    /**
     * @return array<class-string>
     */
    protected function getHeaderWidgets(): array
    {
        return [PurchaseSuppliersChartWidget::class];
    }
}
