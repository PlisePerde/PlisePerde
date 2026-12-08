<?php

declare(strict_types=1);

namespace App\Filament\Resources\InfoPages\Pages;

use App\Filament\Resources\InfoPages\ColoursInfoPageResource;

final class EditColoursInfoPage extends EditInfoPage
{
    #[\Override]
    protected static string $resource = ColoursInfoPageResource::class;
}
