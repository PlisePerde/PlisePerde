<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Integer rounding policy for ratio arithmetic (pricing-engine FYT-08).
 * The active mode comes from `config('pricing.rounding_mode')`; callers pass it explicitly.
 */
enum RoundingMode: string
{
    case HalfUp = 'half_up';
    case HalfEven = 'half_even';
}
