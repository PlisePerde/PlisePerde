<?php

declare(strict_types=1);

namespace App\Services\Privacy\Retention;

use Carbon\CarbonImmutable;

/**
 * One category of data-retention.md §2 that ends after a period: how many rows are due and how they are ended. A step works in
 * batches and may run again at any time: ended rows are no longer due.
 */
interface RetentionStep
{
    /** Stable name used in the report. */
    public function key(): string;

    /**
     * False for purely technical records, which are ended on schedule. True for the categories RET-02 holds back: until the
     * period is confirmed they are only counted.
     */
    public function needsConfirmation(): bool;

    /** True when the shop has set this step's own period, which is a confirmation of it. */
    public function periodIsSet(): bool;

    public function cutoff(): CarbonImmutable;

    public function countDue(): int;

    /**
     * @return int records deleted or anonymised
     */
    public function end(): int;
}
