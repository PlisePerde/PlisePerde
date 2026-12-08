<?php

declare(strict_types=1);

namespace App\Filament\Resources\InstallationChecklistItems\Pages;

use App\Filament\Concerns\SavesChecklistLabels;
use App\Filament\Resources\InstallationChecklistItems\InstallationChecklistItemResource;
use App\Models\InstallationChecklistItem;
use Filament\Resources\Pages\EditRecord;

final class EditInstallationChecklistItem extends EditRecord
{
    use SavesChecklistLabels;

    #[\Override]
    protected static string $resource = InstallationChecklistItemResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $item = $this->getRecord();
        assert($item instanceof InstallationChecklistItem);
        $data['labels'] = $item->translations()->pluck('label', 'locale')->all();
        $data['help_texts'] = $item->translations()->pluck('help_text', 'locale')->all();

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        return $this->stripLabels($data);
    }

    protected function afterSave(): void
    {
        $item = $this->getRecord();
        assert($item instanceof InstallationChecklistItem);
        $this->writeLabels($item);
    }
}
