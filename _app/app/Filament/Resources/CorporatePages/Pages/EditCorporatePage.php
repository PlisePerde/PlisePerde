<?php

declare(strict_types=1);

namespace App\Filament\Resources\CorporatePages\Pages;

use App\Filament\Resources\CorporatePages\CorporatePageResource;

final class EditCorporatePage extends EditCorporatePageRecord
{
    #[\Override]
    protected static string $resource = CorporatePageResource::class;
}
