<?php

declare(strict_types=1);

namespace App\Filament\Resources\Colours\Pages;

use App\Filament\Resources\Colours\ColourResource;
use App\Services\Catalog\Colours\ColourEditor;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

final class CreateColour extends CreateRecord
{
    #[\Override]
    protected static string $resource = ColourResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        return app(ColourEditor::class)->saveColour(null, $data);
    }
}
