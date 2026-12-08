<?php

declare(strict_types=1);

namespace App\Filament\Resources\ProductionJobs\Pages;

use App\Filament\Concerns\HasSavedViews;
use App\Filament\Resources\ProductionJobs\ProductionJobResource;
use App\Filament\Resources\ProductionJobs\ProductionQueues;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

final class ListProductionJobs extends ListRecords
{
    #[\Override]
    protected static string $resource = ProductionJobResource::class;

    use HasSavedViews;

    protected function getHeaderActions(): array
    {
        return [$this->savedViewActions()];
    }

    /**
     * The workshop opens on the open jobs; finished and cancelled ones stay under "all".
     *
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        $tabs = [];

        foreach (ProductionQueues::NAMES as $name) {
            $tabs[$name] = Tab::make(__('production_tabs.'.$name))->modifyQueryUsing(static fn (Builder $query): Builder => ProductionQueues::apply($query, $name));
        }

        $tabs['all'] = Tab::make(__('production_tabs.all'));

        return $tabs;
    }
}
