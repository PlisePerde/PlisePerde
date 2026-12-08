<?php

declare(strict_types=1);

namespace App\Data\Automations;

use Carbon\CarbonImmutable;

/**
 * The one-time code that goes into an abandoned-cart message: its text, when it stops working and what it is worth
 * (`percent` as basis points, `fixed_amount` in minor units of the base currency).
 */
final readonly class RecoveryCode
{
    public function __construct(public string $code, public CarbonImmutable $endsAt, public string $type, public int $value) {}
}
