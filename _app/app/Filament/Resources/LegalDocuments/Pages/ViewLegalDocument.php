<?php

declare(strict_types=1);

namespace App\Filament\Resources\LegalDocuments\Pages;

use App\Filament\Resources\LegalDocuments\LegalDocumentResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

final class ViewLegalDocument extends ViewRecord
{
    #[\Override]
    protected static string $resource = LegalDocumentResource::class;

    protected function getHeaderActions(): array
    {
        return [EditAction::make()->label(__('seo_panel.section'))];
    }
}
