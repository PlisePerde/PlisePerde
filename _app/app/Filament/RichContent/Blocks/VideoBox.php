<?php

declare(strict_types=1);

namespace App\Filament\RichContent\Blocks;

use App\Filament\RichContent\ContentBox;
use App\Filament\Schemas\FileBlockFields;
use Filament\Support\Icons\Heroicon;

final class VideoBox extends ContentBox
{
    public static function getId(): string
    {
        return 'video';
    }

    public static function getIcon(): Heroicon
    {
        return Heroicon::OutlinedFilm;
    }

    protected static function labelKey(): string
    {
        return 'content_block_fields.video';
    }

    protected static function fields(): array
    {
        return FileBlockFields::videoFields();
    }
}
