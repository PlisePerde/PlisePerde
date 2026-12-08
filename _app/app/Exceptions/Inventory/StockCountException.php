<?php

declare(strict_types=1);

namespace App\Exceptions\Inventory;

use App\Exceptions\Concerns\HasUserMessage;
use RuntimeException;

final class StockCountException extends RuntimeException
{
    use HasUserMessage;

    private const string FAILURE_GROUP = 'stock_count';

    public static function notOpen(): self
    {
        return self::because('not_open', 'The count session is no longer open.');
    }

    public static function empty(): self
    {
        return self::because('empty', 'A count session needs at least one counted line.');
    }

    public static function invalidLine(): self
    {
        return self::because('invalid_line', 'The counted line names a lot of another material or an impossible quantity.');
    }

    public static function secondPersonRequired(int $large): self
    {
        return self::because('second_person', 'A count with a large difference is approved by somebody who counted none of its lines.', ['count' => (string) $large]);
    }

    public static function belowReserved(string $materialCode, string $orders): self
    {
        return self::because('below_reserved', "The count of {$materialCode} is below the reserved quantity (STK-36).", ['material' => $materialCode, 'orders' => $orders]);
    }

    public static function movedSinceCount(string $materialCode): self
    {
        return self::because('moved_since_count', "Stock of {$materialCode} moved after it was counted.", ['material' => $materialCode]);
    }

    public static function lotsExceedCount(string $materialCode): self
    {
        return self::because('lots_exceed', "The counted lots of {$materialCode} do not add up with its stock.", ['material' => $materialCode]);
    }
}
