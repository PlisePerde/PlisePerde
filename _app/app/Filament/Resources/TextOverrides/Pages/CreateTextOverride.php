<?php

declare(strict_types=1);

namespace App\Filament\Resources\TextOverrides\Pages;

use App\Filament\Resources\TextOverrides\TextOverrideResource;
use Filament\Resources\Pages\CreateRecord;

final class CreateTextOverride extends CreateRecord
{
    #[\Override]
    protected static string $resource = TextOverrideResource::class;
}
