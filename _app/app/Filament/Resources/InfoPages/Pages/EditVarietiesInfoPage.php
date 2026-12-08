<?php

declare(strict_types=1);

namespace App\Filament\Resources\InfoPages\Pages;

use App\Filament\Resources\InfoPages\VarietiesInfoPageResource;

final class EditVarietiesInfoPage extends EditInfoPage
{
    #[\Override]
    protected static string $resource = VarietiesInfoPageResource::class;
}
