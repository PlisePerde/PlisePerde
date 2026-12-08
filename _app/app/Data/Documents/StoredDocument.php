<?php

declare(strict_types=1);

namespace App\Data\Documents;

/**
 * One stored customer document: its public id, readable file name (DOK-33), bytes and hash.
 */
final readonly class StoredDocument
{
    public function __construct(public string $publicId, public string $fileName, public string $bytes, public string $sha256) {}
}
