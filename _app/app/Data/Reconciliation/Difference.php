<?php

declare(strict_types=1);

namespace App\Data\Reconciliation;

/**
 * One difference a check found. `subjectKey` names the record (`material:42`, `order:<public_id>`); neither field carries
 * personal data. `detail` is a short technical code the panel translates.
 */
final readonly class Difference
{
    public function __construct(public string $subjectKey, public string $detail, public ?int $expected = null, public ?int $actual = null) {}
}
