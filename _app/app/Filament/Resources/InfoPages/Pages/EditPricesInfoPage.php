<?php

declare(strict_types=1);

namespace App\Filament\Resources\InfoPages\Pages;

use App\Filament\Resources\InfoPages\PricesInfoPageResource;

final class EditPricesInfoPage extends EditInfoPage
{
    #[\Override]
    protected static string $resource = PricesInfoPageResource::class;
}
