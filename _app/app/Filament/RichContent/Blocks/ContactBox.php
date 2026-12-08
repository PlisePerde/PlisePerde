<?php

declare(strict_types=1);

namespace App\Filament\RichContent\Blocks;

use App\Filament\RichContent\ContentBox;
use App\Filament\Schemas\RichBlockFields;
use Filament\Support\Icons\Heroicon;

final class ContactBox extends ContentBox
{
    public static function getId(): string
    {
        return 'contact';
    }

    public static function getIcon(): Heroicon
    {
        return Heroicon::OutlinedPhone;
    }

    protected static function labelKey(): string
    {
        return 'content_block_fields.contact';
    }

    protected static function fields(): array
    {
        return RichBlockFields::contactFields();
    }
}
