<?php

declare(strict_types=1);

namespace App\Filament\Resources\InfoPages\Pages;

use App\Filament\Resources\InfoPages\ModelsInfoPageResource;

final class EditModelsInfoPage extends EditInfoPage
{
    #[\Override]
    protected static string $resource = ModelsInfoPageResource::class;
}
