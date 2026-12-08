<?php

declare(strict_types=1);

namespace App\Services\Automations;

/**
 * One way to reach the owner of an abandoned checkout: the channel, the address or number as it is written to, and the key under which
 * the person's permission is kept (canonical e-mail, E.164 number).
 */
final readonly class AbandonedCartTarget
{
    public function __construct(public string $channel, public string $address, public string $recipientKey) {}
}
