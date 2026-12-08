<?php

declare(strict_types=1);

namespace App\Filament\Resources\TextOverrides\Pages;

use App\Filament\Resources\TextOverrides\TextOverrideResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

final class EditTextOverride extends EditRecord
{
    #[\Override]
    protected static string $resource = TextOverrideResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()->label(__('text_override.restore'))];
    }
}
