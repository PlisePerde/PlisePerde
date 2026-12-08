<?php

declare(strict_types=1);

namespace App\Filament\Resources\Colours\Pages;

use App\Filament\Resources\Colours\ColourResource;
use App\Models\Colour;
use App\Services\Catalog\Colours\ColourEditor;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

final class EditColour extends EditRecord
{
    #[\Override]
    protected static string $resource = ColourResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $colour = $this->getRecord();
        assert($colour instanceof Colour);

        return ColourResource::stateOf($colour);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        assert($record instanceof Colour);

        return app(ColourEditor::class)->saveColour($record, $data);
    }
}
