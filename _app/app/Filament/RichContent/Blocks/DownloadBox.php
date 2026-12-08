<?php

declare(strict_types=1);

namespace App\Filament\RichContent\Blocks;

use App\Filament\RichContent\ContentBox;
use App\Filament\Schemas\FileBlockFields;
use Filament\Support\Icons\Heroicon;

final class DownloadBox extends ContentBox
{
    public static function getId(): string
    {
        return 'download';
    }

    public static function getIcon(): Heroicon
    {
        return Heroicon::OutlinedArrowDownTray;
    }

    protected static function labelKey(): string
    {
        return 'content_block_fields.download';
    }

    protected static function fields(): array
    {
        return FileBlockFields::downloadFields();
    }
}
