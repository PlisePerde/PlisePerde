<?php

declare(strict_types=1);

namespace App\Data\Messaging;

use Carbon\CarbonImmutable;

/**
 * The send gate's answer: send now, send later (quiet hours) or do not send (reason is an automation skip reason).
 */
final readonly class GateDecision
{
    private function __construct(public bool $allowed, public ?string $reason, public ?CarbonImmutable $sendAt) {}

    public static function send(): self
    {
        return new self(true, null, null);
    }

    public static function deferTo(CarbonImmutable $sendAt): self
    {
        return new self(true, 'quiet_hours_rescheduled', $sendAt);
    }

    public static function deny(string $reason): self
    {
        return new self(false, $reason, null);
    }
}
