<?php

declare(strict_types=1);

namespace App\Filament\Resources\DealerApplications\Pages;

use App\Filament\Resources\DealerApplications\DealerApplicationResource;
use Filament\Resources\Pages\ListRecords;

final class ListDealerApplications extends ListRecords
{
    #[\Override]
    protected static string $resource = DealerApplicationResource::class;
}
