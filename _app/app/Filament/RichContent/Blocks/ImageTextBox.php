<?php

declare(strict_types=1);

namespace App\Filament\RichContent\Blocks;

use App\Filament\RichContent\ContentBox;
use App\Filament\Schemas\RichBlockFields;
use Filament\Support\Icons\Heroicon;

final class ImageTextBox extends ContentBox
{
    public static function getId(): string
    {
        return 'image_text';
    }

    public static function getIcon(): Heroicon
    {
        return Heroicon::OutlinedNewspaper;
    }

    protected static function labelKey(): string
    {
        return 'content_block_fields.image_text';
    }

    protected static function fields(): array
    {
        return RichBlockFields::imageTextFields();
    }
}
