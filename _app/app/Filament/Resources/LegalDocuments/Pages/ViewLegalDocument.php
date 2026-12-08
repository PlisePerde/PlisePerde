<?php

declare(strict_types=1);

namespace App\Filament\Resources\LegalDocuments\Pages;

use App\Filament\Resources\LegalDocuments\LegalDocumentResource;
use Filament\Resources\Pages\ViewRecord;

final class ViewLegalDocument extends ViewRecord
{
    #[\Override]
    protected static string $resource = LegalDocumentResource::class;
}
