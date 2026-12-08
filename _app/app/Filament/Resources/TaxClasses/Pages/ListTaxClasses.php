<?php

declare(strict_types=1);

namespace App\Filament\Resources\TaxClasses\Pages;

use App\Filament\Concerns\ShowsMenuTabs;
use App\Filament\Resources\TaxClasses\TaxClassResource;
use Filament\Resources\Pages\ListRecords;

final class ListTaxClasses extends ListRecords
{
    use ShowsMenuTabs;

    #[\Override]
    protected static string $resource = TaxClassResource::class;
}
