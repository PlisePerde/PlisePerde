<?php

declare(strict_types=1);

namespace App\Data\Catalog;

/**
 * A colour series as it can be told to search engines in one language (ADR-0753).
 */
final readonly class ColourFamilyGroup
{
    /**
     * @param  array<int, array{url: string, colour: string}>  $members  by product id, in catalogue order
     */
    public function __construct(public string $publicId, public string $name, public ?string $description, public array $members) {}
}
