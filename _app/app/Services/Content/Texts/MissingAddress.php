<?php

declare(strict_types=1);

namespace App\Services\Content\Texts;

use RuntimeException;

/**
 * A content text links to a post or page this shop does not have; the text that needs it is left unwritten.
 */
final class MissingAddress extends RuntimeException
{
    public static function of(string $kind, string $key, string $locale): self
    {
        return new self("no address for {$kind} {$key} [{$locale}]");
    }
}
