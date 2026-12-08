<?php

declare(strict_types=1);

namespace App\Filament\Resources\Zones\Pages;

use App\Filament\Resources\Zones\ZoneResource;
use App\Models\Zone;
use App\Services\Regions\ZoneNames;
use Filament\Resources\Pages\EditRecord;

/**
 * The five language names live in zone_translations; they are loaded into the form and written back after the zone is saved.
 */
final class EditZone extends EditRecord
{
    #[\Override]
    protected static string $resource = ZoneResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $record = $this->getRecord();

        if ($record instanceof Zone) {
            $data['translations'] = app(ZoneNames::class)->of($record->id);
        }

        return $data;
    }

    /**
     * The names are not zone columns (they are written after the save), so they never reach the model's attributes.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        unset($data['translations']);

        return $data;
    }

    protected function afterSave(): void
    {
        $record = $this->getRecord();
        $translations = (array) ($this->data['translations'] ?? []);

        if (! $record instanceof Zone) {
            return;
        }

        app(ZoneNames::class)->sync($record, $translations);
    }
}
