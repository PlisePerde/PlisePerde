<?php

declare(strict_types=1);

namespace App\Exceptions\Pricing;

use App\Exceptions\Concerns\HasUserMessage;
use RuntimeException;

/**
 * A bulk price change that cannot be applied or undone as a whole; nothing is changed when this is thrown.
 */
final class BulkPriceException extends RuntimeException
{
    use HasUserMessage;

    private const string FAILURE_GROUP = 'bulk_price';

    public static function nothingToChange(): self
    {
        return self::because('nothing_to_change', 'The selection has no price to change.');
    }

    public static function outOfRange(int $count): self
    {
        return self::because('out_of_range', "{$count} price(s) would leave the allowed range 0…max; nothing was changed.", ['count' => $count]);
    }

    public static function unknownTarget(string $type, int $id): self
    {
        return self::because('unknown_target', "No {$type} price with id {$id} exists.", ['type' => $type, 'id' => $id]);
    }

    public static function reasonRequired(): self
    {
        return self::because('reason_required', 'Calling off a scheduled change needs a reason.');
    }

    public static function notCancellable(): self
    {
        return self::because('not_cancellable', 'Only a change that is still scheduled can be called off.');
    }

    public static function notRevertible(string $status): self
    {
        return self::because('not_revertible', "A {$status} change cannot be undone.");
    }

    public static function changedSince(int $count): self
    {
        return self::because('changed_since', "{$count} price(s) were changed again after this batch; undo them first or fix them by hand.", ['count' => $count]);
    }
}
