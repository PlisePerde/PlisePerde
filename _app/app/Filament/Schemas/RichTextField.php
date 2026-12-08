<?php

declare(strict_types=1);

namespace App\Filament\Schemas;

use App\Filament\RichContent\HtmlSourcePlugin;
use App\Services\Content\RichText;
use Filament\Forms\Components\RichEditor;

/**
 * The one RichEditor of the panels (CK-023): a short toolbar without images or colours, content upgraded on load
 * (plain legacy text becomes paragraphs) and cleaned to the RichText allow-list before it is saved.
 */
final class RichTextField
{
    /**
     * @var list<list<string>>
     */
    public const array TOOLBAR = [
        ['bold', 'italic', 'underline', 'strike', 'link'],
        ['h2', 'h3'],
        ['bulletList', 'orderedList', 'blockquote'],
        ['table'],
        ['undo', 'redo'],
    ];

    public static function make(string $name): RichEditor
    {
        return RichEditor::make($name)
            ->plugins([HtmlSourcePlugin::make()])
            ->toolbarButtons([...self::TOOLBAR, [HtmlSourcePlugin::TOOL]])
            ->afterStateHydrated(static fn (RichEditor $component, mixed $state): RichEditor => $component->state(RichText::forEditor(is_string($state) ? $state : null)))
            ->dehydrateStateUsing(static fn (mixed $state): ?string => RichText::store(is_string($state) ? $state : null))
            ->columnSpanFull();
    }
}
