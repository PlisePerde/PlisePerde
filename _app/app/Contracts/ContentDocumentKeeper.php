<?php

declare(strict_types=1);

namespace App\Contracts;

/**
 * Decides which text of a block document is stored on a save: the old one while the editor shows both the same (ADR-0763).
 */
interface ContentDocumentKeeper
{
    /**
     * @param  array<string, mixed>  $document  the block document about to be stored
     */
    public function keepUnchanged(?string $previous, array $document): string;
}
