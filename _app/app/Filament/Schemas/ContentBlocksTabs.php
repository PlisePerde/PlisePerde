<?php

declare(strict_types=1);

namespace App\Filament\Schemas;

use App\Rules\TurkishHeading;
use Closure;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Section;

/**
 * The language tabs of a block-based content record (CMS page, blog post): title, slug, short text, ready switch and the
 * content editor. The two screens differ only by their label group (`admin.pages` / `admin.posts`) and the
 * name of the short text column (`summary` / `excerpt`). The tab skeleton comes from TranslationTabs.
 */
final class ContentBlocksTabs
{
    /**
     * @param  (Closure(string): list<Component>)|null  $extra  fields one record kind adds below the short text
     */
    public static function card(string $labelGroup, string $summaryField, ?Closure $extra = null, bool $mainOnly = false): Section
    {
        return TranslationTabs::card(static fn (string $prefix, string $locale): array => [
            TextInput::make($prefix.'.title')->label(__($labelGroup.'.title_field'))->maxLength(255)->rule(new TurkishHeading($locale)),
            TextInput::make($prefix.'.slug')->label(__($labelGroup.'.slug'))->helperText(__('admin.catalog.slug_hint'))->maxLength(150)->regex('/^[a-z0-9]+(-[a-z0-9]+)*$/'),
            Textarea::make($prefix.'.'.$summaryField)->label(__($labelGroup.'.'.$summaryField))->maxLength(500)->rows(2),
            ...($extra instanceof Closure ? $extra($prefix) : []),
            Toggle::make($prefix.'.reviewed')->label(__($labelGroup.'.reviewed'))->helperText(__($labelGroup.'.reviewed_help')),
            Toggle::make($prefix.'.is_ready')->label(__($labelGroup.'.ready')),
            ContentEditorField::make($prefix.'.blocks', (string) __($labelGroup.'.content')),
        ], requiresMainName: true, mainFields: ['title'], mainOnly: $mainOnly);
    }
}
