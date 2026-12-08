<?php

declare(strict_types=1);

namespace App\Exceptions\Documents;

use App\Enums\DocumentType;
use RuntimeException;

/**
 * A customer document is not made in a language that is missing a text it prints (DOK-11): never a silent fall back to
 * another language. The message starts with `blocked_missing_locale`, so a failed delivery in the outbox says why.
 */
final class MissingDocumentTranslationException extends RuntimeException
{
    /**
     * @param  list<string>  $keys
     */
    public static function for(DocumentType $type, string $locale, array $keys): self
    {
        return new self(sprintf('blocked_missing_locale: %s %s misses %s', $type->value, $locale, implode(', ', array_slice($keys, 0, 5))));
    }

    public function userMessage(): string
    {
        return (string) __('documents_blocks.blocked_missing_locale');
    }
}
