<?php

declare(strict_types=1);

namespace App\Filament\Schemas;

use App\Filament\RichContent\BlockEditor;
use App\Filament\RichContent\Blocks\ContactBox;
use App\Filament\RichContent\Blocks\DownloadBox;
use App\Filament\RichContent\Blocks\FaqBox;
use App\Filament\RichContent\Blocks\ImageBox;
use App\Filament\RichContent\Blocks\ImageTextBox;
use App\Filament\RichContent\Blocks\TableBox;
use App\Filament\RichContent\Blocks\VideoBox;
use App\Filament\RichContent\ContentBox;
use App\Filament\RichContent\HtmlSourcePlugin;
use App\Services\Content\PageBlocks;
use Closure;
use Filament\Forms\Components\RichEditor;

/**
 * The one content editor of pages, blog posts and product texts (ADR-0763): ordinary text with headings, lists, tables,
 * links and quotes, and an insert panel for the parts that have fields of their own.
 */
final class ContentEditorField
{
    /**
     * @var list<class-string<ContentBox>>
     */
    public const array BOXES = [ImageBox::class, FaqBox::class, TableBox::class, ImageTextBox::class, ContactBox::class, VideoBox::class, DownloadBox::class];

    public static function make(string $name, string $label): BlockEditor
    {
        return BlockEditor::make($name)
            ->label($label)
            ->helperText(__('content_block_fields.editor.hint'))
            ->json()
            ->customBlocks(self::BOXES)
            ->plugins([HtmlSourcePlugin::make()])
            ->toolbarButtons([...RichTextField::TOOLBAR, ['customBlocks', HtmlSourcePlugin::TOOL]])
            ->rule(static fn (RichEditor $component): Closure => static function (string $attribute, mixed $value, Closure $fail) use ($component): void {
                $boxes = collect(self::BOXES)->keyBy(static fn (string $box): string => $box::getId());

                foreach ((array) $component->getState() as $block) {
                    $box = $boxes->get((string) ($block['type'] ?? ''));

                    if ($box !== null && PageBlocks::document([$block])['blocks'] === []) {
                        $fail(__('content_block_fields.editor.box_incomplete', ['box' => $box::getLabel()]));
                    }
                }
            })
            ->columnSpanFull();
    }
}
