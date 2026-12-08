<?php

declare(strict_types=1);

namespace App\Filament\Schemas;

use Filament\Forms\Components\Builder;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Component;

/**
 * The input kinds that need a whole row of a two-column card (ADR-0331): long text, uploads, lists and option groups.
 */
final class WideFields
{
    public const array KINDS = [Textarea::class, FileUpload::class, Repeater::class, Radio::class, TagsInput::class, CheckboxList::class, Builder::class, KeyValue::class];

    public static function is(Component $component): bool
    {
        return array_any(self::KINDS, static fn (string $kind): bool => $component instanceof $kind);
    }
}
