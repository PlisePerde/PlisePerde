<?php

declare(strict_types=1);

namespace App\Filament\Resources\CorporatePages\Pages;

use App\Filament\Resources\CorporatePages\CorporatePageResource;
use Filament\Resources\Pages\ListRecords;

final class ListCorporatePages extends ListRecords
{
    #[\Override]
    protected static string $resource = CorporatePageResource::class;
}
