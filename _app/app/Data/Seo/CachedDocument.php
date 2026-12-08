<?php

declare(strict_types=1);

namespace App\Data\Seo;

use Carbon\CarbonInterface;

/**
 * A generated technical document as it is served: its text and when that text last really changed (`Last-Modified`).
 */
final readonly class CachedDocument
{
    public function __construct(public string $body, public CarbonInterface $modified) {}
}
