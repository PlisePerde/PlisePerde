<?php

declare(strict_types=1);

namespace App\ValueObjects;

/**
 * The address of removed content: the path that replaces it, or null when it is gone (410).
 */
final readonly class RemovedAddress
{
    public function __construct(public ?string $replacementPath) {}
}
