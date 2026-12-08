<?php

declare(strict_types=1);

namespace App\Exceptions\Regions;

use App\Exceptions\Concerns\HasUserMessage;
use RuntimeException;

final class FxRateException extends RuntimeException
{
    use HasUserMessage;

    private const string FAILURE_GROUP = 'fx_rate';

    public static function invalid(): self
    {
        return self::because('invalid', 'The exchange rate must be a positive amount with at most six decimals for a known currency.');
    }

    public static function needsConfirmation(): self
    {
        return self::because('needs_confirmation', 'The rate differs from the last one by more than the allowed share and was not confirmed.');
    }

    public static function alreadyRecorded(): self
    {
        return self::because('already_recorded', 'A rate of this kind is already recorded for this currency and date; rates never change, enter the correction with a later date.');
    }
}
