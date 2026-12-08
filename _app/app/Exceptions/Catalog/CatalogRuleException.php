<?php

declare(strict_types=1);

namespace App\Exceptions\Catalog;

use RuntimeException;

/**
 * A catalogue rule that every writer must keep, whatever screen or import it comes from.
 */
final class CatalogRuleException extends RuntimeException
{
    public static function typeLockedAfterPublication(): self
    {
        return new self('The type of a product cannot change after its first publication (KAT-02).');
    }

    public static function unknownPriceTable(int $id): self
    {
        return new self("Price table {$id} does not exist for this product.");
    }

    public static function defaultTranslationRequired(string $locale): self
    {
        return new self("The default language text ({$locale}) cannot be removed (KAT-37).");
    }
}
