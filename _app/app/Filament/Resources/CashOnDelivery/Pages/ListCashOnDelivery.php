<?php

declare(strict_types=1);

namespace App\Filament\Resources\CashOnDelivery\Pages;

use App\Filament\Resources\CashOnDelivery\CashOnDeliveryResource;
use App\Filament\Widgets\Lists\CashOnDeliveryStatusChartWidget;
use App\Models\Order;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

final class ListCashOnDelivery extends ListRecords
{
    #[\Override]
    protected static string $resource = CashOnDeliveryResource::class;

    /**
     * The first tab holds all open work, so an order whose cash is missing stays in sight after it completes on its own.
     *
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        return [
            'open' => $this->tab('open', static fn (Builder $query): Builder => CashOnDeliveryResource::openWork($query)),
            'confirm' => $this->tab('confirm', static fn (Builder $query): Builder => CashOnDeliveryResource::waitingConfirmation($query)),
            'collect' => $this->tab('collect', static fn (Builder $query): Builder => CashOnDeliveryResource::waitingCollection($query)),
            'refused' => $this->tab('refused', static fn (Builder $query): Builder => $query->whereHas('cashRefusals')),
            'all' => Tab::make(__('cod_tabs.all')),
        ];
    }

    /**
     * @param  \Closure(Builder<Order>): Builder<Order>  $query
     */
    private function tab(string $name, \Closure $query): Tab
    {
        return Tab::make(__('cod_tabs.'.$name))->modifyQueryUsing($query);
    }

    /**
     * @return array<class-string>
     */
    protected function getHeaderWidgets(): array
    {
        return [CashOnDeliveryStatusChartWidget::class];
    }
}
