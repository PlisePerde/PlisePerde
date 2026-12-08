<?php

declare(strict_types=1);

namespace App\Filament\Resources\InstallationChecklistItems\Pages;

use App\Filament\Concerns\SavesChecklistLabels;
use App\Filament\Resources\InstallationChecklistItems\InstallationChecklistItemResource;
use App\Models\InstallationChecklistItem;
use Filament\Resources\Pages\CreateRecord;

final class CreateInstallationChecklistItem extends CreateRecord
{
    use SavesChecklistLabels;

    #[\Override]
    protected static string $resource = InstallationChecklistItemResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return $this->stripLabels($data);
    }

    protected function afterCreate(): void
    {
        $item = $this->getRecord();
        assert($item instanceof InstallationChecklistItem);
        $this->writeLabels($item);
    }
}
