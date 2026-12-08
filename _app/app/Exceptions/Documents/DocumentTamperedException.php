<?php

declare(strict_types=1);

namespace App\Exceptions\Documents;

use RuntimeException;

/**
 * A stored customer document no longer matches the hash written when it was made (documents.md §6): it is not handed out.
 */
final class DocumentTamperedException extends RuntimeException
{
    public static function of(string $publicId): self
    {
        return new self('The stored document '.$publicId.' does not match its recorded hash.');
    }
}
