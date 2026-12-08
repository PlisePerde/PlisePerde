<?php

declare(strict_types=1);

namespace App\Filament\Resources\ColourSeries\Pages;

use App\Filament\Resources\ColourSeries\ColourSeriesResource;
use App\Models\ColourSeries;
use App\Services\Catalog\Colours\ColourEditor;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

final class EditColourSeries extends EditRecord
{
    #[\Override]
    protected static string $resource = ColourSeriesResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $series = $this->getRecord();
        assert($series instanceof ColourSeries);

        return ColourSeriesResource::stateOf($series);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        assert($record instanceof ColourSeries);

        return app(ColourEditor::class)->saveSeries($record, $data);
    }
}
