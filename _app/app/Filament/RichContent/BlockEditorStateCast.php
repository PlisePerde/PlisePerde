<?php

declare(strict_types=1);

namespace App\Filament\RichContent;

use Filament\Forms\Components\RichEditor\StateCasts\RichEditorStateCast;
use Filament\Schemas\Components\StateCasts\Contracts\StateCast;

/**
 * Blocks come in as one document of the editor and leave it as blocks again; what is already a document passes through.
 */
final readonly class BlockEditorStateCast implements StateCast
{
    public function __construct(private RichEditorStateCast $editor, private EditorDocument $documents) {}

    /**
     * @return array<mixed> the blocks as {type, data} rows
     */
    public function get(mixed $state): array
    {
        // Saving asks twice: Filament puts this value back into the checked data and casts that once more.
        if (is_array($state) && $state !== [] && array_is_list($state)) {
            return $state;
        }

        $document = $this->editor->get($state);

        return is_array($document) ? $this->documents->toBlocks($document) : [];
    }

    /**
     * @return array<string, mixed>
     */
    public function set(mixed $state): array
    {
        if (is_array($state) && ($state['type'] ?? null) !== 'doc') {
            $state = $this->documents->toHtml($state);
        }

        return $this->editor->set($state === '' ? null : $state);
    }
}
