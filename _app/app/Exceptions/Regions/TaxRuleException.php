<?php

declare(strict_types=1);

namespace App\Exceptions\Regions;

use App\Exceptions\Concerns\HasUserMessage;
use RuntimeException;

final class TaxRuleException extends RuntimeException
{
    use HasUserMessage;

    private const string FAILURE_GROUP = 'tax_rule';

    public static function overlap(): self
    {
        return self::because('overlap', 'This tax rate overlaps another rate of the same zone, class and code.');
    }

    public static function pastStart(): self
    {
        return self::because('past_start', 'A new tax rate cannot start in the past.');
    }

    public static function invalidPeriod(): self
    {
        return self::because('invalid_period', 'The end date must be after the start date.');
    }
}
