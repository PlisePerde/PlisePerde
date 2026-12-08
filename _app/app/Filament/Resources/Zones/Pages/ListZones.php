<?php

declare(strict_types=1);

namespace App\Filament\Resources\Zones\Pages;

use App\Filament\Concerns\ShowsMenuTabs;
use App\Filament\Resources\Zones\ZoneResource;
use Filament\Resources\Pages\ListRecords;

final class ListZones extends ListRecords
{
    use ShowsMenuTabs;

    #[\Override]
    protected static string $resource = ZoneResource::class;
}
