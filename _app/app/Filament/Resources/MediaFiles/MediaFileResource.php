<?php

declare(strict_types=1);

namespace App\Filament\Resources\MediaFiles;

use App\Filament\Resources\MediaFiles\Pages\ListMediaFiles;
use App\Filament\Resources\MediaFiles\Tables\MediaFilesTable;
use App\Models\Media;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

/**
 * Media library at /admin/media/ (docs/06-panels/blueprints/admin-media-library.md): folders, many-file upload, bulk work on a
 * Shift-selected range, usage counts, bin and per-language images. Files are never edited as records; every change is a table action.
 */
final class MediaFileResource extends Resource
{
    #[\Override]
    protected static ?string $model = Media::class;

    #[\Override]
    protected static ?string $slug = 'media';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoto;

    public static function table(Table $table): Table
    {
        return MediaFilesTable::configure($table);
    }

    public static function getPages(): array
    {
        return ['index' => ListMediaFiles::route('/')];
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getModelLabel(): string
    {
        return __('model_labels.media_file');
    }

    public static function getPluralModelLabel(): string
    {
        return __('media_library.title');
    }
}
