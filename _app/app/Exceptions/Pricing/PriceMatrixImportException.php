<?php

declare(strict_types=1);

namespace App\Exceptions\Pricing;

use RuntimeException;

/**
 * A pasted price table that cannot be accepted: every problem is a coded line, nothing is written (FYT-21).
 */
final class PriceMatrixImportException extends RuntimeException
{
    /**
     * @param  list<array{line: int|null, code: string, part?: string, values?: array<string, int|string>}>  $problems
     */
    public function __construct(public readonly array $problems)
    {
        parent::__construct('The price table has '.count($problems).' problem(s).');
    }
}
