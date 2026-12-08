<?php

declare(strict_types=1);

namespace App\Filament\Resources\ShippingCarriers\Pages;

use App\Filament\Concerns\ShowsMenuTabs;
use App\Filament\Resources\ShippingCarriers\ShippingCarrierResource;
use Filament\Resources\Pages\ListRecords;

final class ListShippingCarriers extends ListRecords
{
    use ShowsMenuTabs;

    #[\Override]
    protected static string $resource = ShippingCarrierResource::class;
}
