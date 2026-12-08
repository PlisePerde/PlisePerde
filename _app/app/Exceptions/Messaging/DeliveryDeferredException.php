<?php

declare(strict_types=1);

namespace App\Exceptions\Messaging;

use Carbon\CarbonImmutable;
use RuntimeException;

/**
 * A commercial message reached the sender inside quiet hours: it is not refused and not lost, the caller keeps it and tries again after $resumeAt (ADR-0120).
 */
final class DeliveryDeferredException extends RuntimeException
{
    public function __construct(public readonly CarbonImmutable $resumeAt)
    {
        parent::__construct('Quiet hours: the message waits until '.$resumeAt->toIso8601String().'.');
    }
}
