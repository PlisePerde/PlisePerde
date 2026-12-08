<?php

declare(strict_types=1);

namespace App\Services\Documents;

use App\Enums\DocumentType;

/**
 * The readable file name of a customer document in its own language, built from a public id, never an internal one
 * (DOK-33): e.g. "auftragsbestaetigung-01JD…-de.pdf".
 */
final readonly class DocumentFileName
{
    public function for(DocumentType $type, string $reference, string $locale): string
    {
        return __('documents_files.'.$type->value, [], $locale).'-'.$reference.'-'.$locale.'.pdf';
    }
}
