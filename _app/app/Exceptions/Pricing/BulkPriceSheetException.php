<?php

declare(strict_types=1);

namespace App\Exceptions\Pricing;

use RuntimeException;

/**
 * A price spreadsheet that cannot be accepted: every problem is a coded line, nothing is read further or written (T-3.8.03).
 */
final class BulkPriceSheetException extends RuntimeException
{
    /**
     * @param  list<array{line: int|null, code: string}>  $problems
     */
    public function __construct(public readonly array $problems)
    {
        parent::__construct('The price sheet has '.count($problems).' problem(s).');
    }
}
