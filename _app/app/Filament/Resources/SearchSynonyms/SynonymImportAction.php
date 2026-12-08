<?php

declare(strict_types=1);

namespace App\Filament\Resources\SearchSynonyms;

use App\Filament\Support\SheetImportAction;
use App\Models\SearchSynonymGroup;
use App\Services\Search\SynonymImport;
use Filament\Actions\Action;
use Illuminate\Support\Facades\Auth;

/**
 * Many synonym groups from a file (BX-03). Importing both adds and replaces groups, so it needs both rights.
 */
final class SynonymImportAction
{
    public static function make(): Action
    {
        return SheetImportAction::make(
            'importSynonyms',
            (string) __('content_followups.synonyms.import_help'),
            static fn (): bool => (bool) Auth::user()?->can('create', SearchSynonymGroup::class) && (bool) Auth::user()->can('Update:SearchSynonymGroup'),
            static fn (string $path, string $extension): array => app(SynonymImport::class)->read($path, $extension),
            static fn (string $path, string $extension): array => app(SynonymImport::class)->apply($path, $extension, Auth::user()),
        );
    }
}
