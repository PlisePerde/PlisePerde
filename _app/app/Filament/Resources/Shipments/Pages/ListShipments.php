<?php

declare(strict_types=1);

namespace App\Filament\Resources\Shipments\Pages;

use App\Filament\Concerns\HasSavedViews;
use App\Filament\Resources\Shipments\ShipmentQueues;
use App\Filament\Resources\Shipments\ShipmentResource;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

final class ListShipments extends ListRecords
{
    #[\Override]
    protected static string $resource = ShipmentResource::class;

    use HasSavedViews;

    protected function getHeaderActions(): array
    {
        return [$this->savedViewActions()];
    }

    /**
     * Parcels in trouble have a tab of their own beside the whole list, so they are not lost among the others.
     *
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        $tabs = ['all' => Tab::make(__('shipment_tabs.all'))];

        foreach (ShipmentQueues::NAMES as $name) {
            $tabs[$name] = Tab::make(__('shipment_tabs.'.$name))->modifyQueryUsing(static fn (Builder $query): Builder => ShipmentQueues::apply($query, $name));
        }

        $problems = ShipmentResource::getNavigationBadge();

        if ($problems !== null) {
            $tabs[ShipmentQueues::PROBLEM]->badge($problems)->badgeColor('danger');
        }

        return $tabs;
    }
}
