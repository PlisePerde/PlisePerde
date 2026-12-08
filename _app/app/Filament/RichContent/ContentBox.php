<?php

declare(strict_types=1);

namespace App\Filament\RichContent;

use App\Services\Content\RichText;
use Filament\Actions\Action;
use Filament\Forms\Components\RichEditor\RichContentCustomBlock;
use Filament\Schemas\Components\Component;
use Filament\Support\Enums\Width;

/**
 * A part of a text with fields of its own (ADR-0763): the "insert" panel of the content editor adds it, a window edits it,
 * and the editor shows a short summary of what it holds.
 */
abstract class ContentBox extends RichContentCustomBlock
{
    private const int SUMMARY_LINES = 6;

    private const int SUMMARY_LENGTH = 120;

    abstract protected static function labelKey(): string;

    /**
     * @return list<Component>
     */
    abstract protected static function fields(): array;

    public static function getLabel(): string
    {
        return (string) __(static::labelKey());
    }

    public static function configureEditorAction(Action $action): Action
    {
        return $action->modalWidth(Width::ThreeExtraLarge)->schema(static::fields());
    }

    /**
     * @param  array<string, mixed>  $config
     */
    public static function toPreviewHtml(array $config): string
    {
        $lines = [];

        array_walk_recursive($config, static function (mixed $value, int|string $key) use (&$lines): void {
            if (is_string($value) && in_array($key, ['title', 'caption', 'question', 'url', 'file', 'columns', 'description'], true)) {
                $line = trim((string) preg_replace('/\s+/u', ' ', RichText::plain($value)));

                if ($line !== '') {
                    $lines[] = mb_strimwidth($line, 0, self::SUMMARY_LENGTH, '…');
                }
            }
        });

        return view('filament.rich-content.box-preview', ['lines' => array_slice($lines, 0, self::SUMMARY_LINES)])->render();
    }
}
