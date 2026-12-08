<?php

declare(strict_types=1);

namespace App\Exceptions\Services;

use RuntimeException;

/**
 * Why the on-site measurement flow refused a step (Q-48, HZM-13). `reason` is the lang key under `measurement.errors`.
 */
final class MeasurementException extends RuntimeException
{
    private function __construct(string $message, public readonly string $reason)
    {
        parent::__construct($message);
    }

    public static function notMeasurementVisit(): self
    {
        return new self('Only a measurement visit can carry measured sizes.', 'not_measurement_visit');
    }

    public static function notInProgress(): self
    {
        return new self('The measurement visit must be in progress.', 'not_in_progress');
    }

    public static function sizeMissing(int $orderItemId): self
    {
        return new self("A measured size is missing or not positive for line {$orderItemId}.", 'size_missing');
    }

    public static function pointsIncomplete(int $orderItemId): self
    {
        return new self("A side of line {$orderItemId} was not measured at all three points.", 'points_incomplete');
    }

    public static function pointsDisagree(int $orderItemId): self
    {
        return new self("The size of line {$orderItemId} is not the narrowest width and longest height of its three point measurement.", 'points_disagree');
    }

    public static function unknownLine(int $orderItemId): self
    {
        return new self("Line {$orderItemId} is not a made-to-measure line of this order.", 'unknown_line');
    }

    public static function outOfLimits(int $orderItemId): self
    {
        return new self("The team's size is outside the product's size limits for line {$orderItemId}.", 'out_of_limits');
    }

    public static function cannotReprice(int $orderItemId): self
    {
        return new self("Line {$orderItemId} cannot be priced again (its cart source is gone).", 'cannot_reprice');
    }

    public static function productionStarted(int $orderItemId): self
    {
        return new self("Production of line {$orderItemId} already started.", 'production_started');
    }

    public static function stockMissing(int $orderItemId): self
    {
        return new self("The new size of line {$orderItemId} needs more material than is free.", 'stock_missing');
    }
}
