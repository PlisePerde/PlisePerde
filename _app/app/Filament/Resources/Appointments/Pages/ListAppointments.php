<?php

declare(strict_types=1);

namespace App\Filament\Resources\Appointments\Pages;

use App\Filament\Concerns\HasSavedViews;
use App\Filament\Resources\Appointments\AppointmentQueues;
use App\Filament\Resources\Appointments\AppointmentResource;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

final class ListAppointments extends ListRecords
{
    #[\Override]
    protected static string $resource = AppointmentResource::class;

    use HasSavedViews;

    protected function getHeaderActions(): array
    {
        return [$this->savedViewActions()];
    }

    /**
     * The list opens on the requests waiting for an answer.
     *
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        $tabs = [];

        foreach (AppointmentQueues::NAMES as $name) {
            $tabs[$name] = Tab::make(__('appointment_tabs.'.$name))->modifyQueryUsing(static fn (Builder $query): Builder => AppointmentQueues::apply($query, $name));
        }

        $tabs['all'] = Tab::make(__('appointment_tabs.all'));
        $waiting = AppointmentResource::getNavigationBadge();

        if ($waiting !== null) {
            $tabs[AppointmentQueues::WAITING]->badge($waiting)->badgeColor('warning');
        }

        return $tabs;
    }
}
