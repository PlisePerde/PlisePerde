<?php

declare(strict_types=1);

namespace App\Exceptions\Production;

use RuntimeException;

/**
 * The typed holiday list has lines that cannot be written; nothing of it is saved.
 */
final class HolidayEntryException extends RuntimeException
{
    /**
     * @param  array<int, string>  $lines  line number => reason code
     */
    public function __construct(public readonly array $lines)
    {
        parent::__construct('holiday entry refused');
    }
}
