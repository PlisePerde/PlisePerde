<?php

declare(strict_types=1);

namespace App\Filament\Resources\InfoPages\Pages;

use App\Filament\Resources\InfoPages\PriceCalculatorInfoPageResource;

final class EditPriceCalculatorInfoPage extends EditInfoPage
{
    #[\Override]
    protected static string $resource = PriceCalculatorInfoPageResource::class;
}
