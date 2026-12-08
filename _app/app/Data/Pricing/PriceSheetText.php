<?php

declare(strict_types=1);

namespace App\Data\Pricing;

/**
 * A spreadsheet price table as the importer's `width;height;amount` lines, with the spreadsheet cell each value came from.
 */
final readonly class PriceSheetText
{
    /**
     * @param  array<int, array{width: string, height: string, amount: string}>  $coordinates  text line number => cell names
     */
    public function __construct(public string $text, public array $coordinates) {}

    public function cellOf(?int $line, ?string $part): ?string
    {
        return $line === null || $part === null ? null : ($this->coordinates[$line][$part] ?? null);
    }
}
