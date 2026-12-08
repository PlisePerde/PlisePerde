<?php

declare(strict_types=1);

namespace App\Filament\Resources\ColourSeries\Pages;

use App\Filament\Resources\ColourSeries\ColourSeriesResource;
use App\Services\Catalog\Colours\ColourEditor;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

final class CreateColourSeries extends CreateRecord
{
    #[\Override]
    protected static string $resource = ColourSeriesResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        return app(ColourEditor::class)->saveSeries(null, $data);
    }
}
