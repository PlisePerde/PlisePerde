<?php

declare(strict_types=1);

namespace App\Filament\RichContent;

use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\RichEditor\StateCasts\RichEditorStateCast;
use Filament\Schemas\Components\StateCasts\Contracts\StateCast;

/**
 * The rich editor whose value outside the field is the block list of PageBlocks (ADR-0763).
 */
final class BlockEditor extends RichEditor
{
    /**
     * @return array<StateCast>
     */
    public function getDefaultStateCasts(): array
    {
        return array_map(
            fn (StateCast $cast): StateCast => $cast instanceof RichEditorStateCast ? new BlockEditorStateCast($cast, app(EditorDocument::class)) : $cast,
            parent::getDefaultStateCasts(),
        );
    }
}
