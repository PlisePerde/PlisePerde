<?php

declare(strict_types=1);

namespace App\Filament\Resources\LegalDocuments\Pages;

use App\Filament\Concerns\SavesSeoMetadata;
use App\Filament\Resources\LegalDocuments\LegalDocumentResource;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

/**
 * The search fields of a legal text (title, description, robots, share data) per language. The text itself is written as versions on
 * the relation manager; this page changes only what search engines and shared links show.
 */
final class EditLegalDocument extends EditRecord
{
    use SavesSeoMetadata;

    #[\Override]
    protected static string $resource = LegalDocumentResource::class;

    protected function getHeaderActions(): array
    {
        return [ViewAction::make()];
    }

    protected function afterSave(): void
    {
        $this->persistSeoMetadata();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return $record;
    }
}
