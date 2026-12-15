<?php

declare(strict_types=1);

namespace App\Filament\RichContent;

use App\Services\Content\RichText;
use Filament\Actions\Action;
use Filament\Forms\Components\CodeEditor;
use Filament\Forms\Components\CodeEditor\Enums\Language;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\RichEditor\EditorCommand;
use Filament\Forms\Components\RichEditor\Plugins\Contracts\RichContentPlugin;
use Filament\Forms\Components\RichEditor\RichEditorTool;
use Filament\Forms\Components\RichEditor\StateCasts\RichEditorStateCast;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;

/**
 * The HTML view of the editor (ADR-0763): the text as source, put back into the editor, which keeps only what it knows.
 */
final class HtmlSourcePlugin implements RichContentPlugin
{
    public const string TOOL = 'htmlSource';

    public static function make(): self
    {
        return app(self::class);
    }

    public function getTipTapPhpExtensions(): array
    {
        return [];
    }

    public function getTipTapJsExtensions(): array
    {
        return [];
    }

    public function getEditorTools(): array
    {
        return [RichEditorTool::make(self::TOOL)->label(__('content_block_fields.editor.html'))->action()->icon(Heroicon::OutlinedCodeBracket)];
    }

    public function getEditorActions(): array
    {
        return [
            Action::make(self::TOOL)
                ->modalHeading(__('content_block_fields.editor.html_heading'))
                ->modalDescription(__('content_block_fields.editor.html_hint'))
                ->modalSubmitActionLabel(__('content_block_fields.editor.html_apply'))
                ->modalWidth(Width::FiveExtraLarge)
                ->visible(static fn (RichEditor $component): bool => ! $component->isDisabled())
                ->fillForm(static fn (RichEditor $component): array => ['html' => self::source($component)])
                ->schema([CodeEditor::make('html')->label(__('content_block_fields.editor.html_source'))->language(Language::Html)->wrap()])
                ->action(static function (array $arguments, array $data, RichEditor $component): void {
                    abort_if($component->isDisabled(), 403);

                    $document = app(RichEditorStateCast::class, ['richEditor' => $component])->set(RichText::clean($data['html'] ?? '') === '' && ! str_contains((string) ($data['html'] ?? ''), 'data-type="customBlock"') ? null : (string) $data['html']);

                    $component->runCommands([EditorCommand::make('setContent', arguments: [$document])], editorSelection: $arguments['editorSelection'] ?? null);
                }),
        ];
    }

    private static function source(RichEditor $component): string
    {
        $document = $component->getRawState();
        $html = $component->getTipTapEditor()->setContent(is_array($document) ? $document : ['type' => 'doc', 'content' => []])->getHTML();

        // One block to a line reads like a text file.
        return (string) preg_replace('~(</(?:p|h[1-6]|ul|ol|li|table|tbody|tr|blockquote|div)>)(?=<)~', "$1\n", $html);
    }
}
