<?php

declare(strict_types=1);

namespace App\Services\Operations;

/**
 * One stored value that still spells the old brand and what it would become (TD-051, TD-127, TD-130).
 */
final readonly class BrandRewriteChange
{
    /**
     * @param  string  $target  "table.column#id" or "settings.group.property"
     */
    public function __construct(public string $target, public string $from, public string $to) {}
}
