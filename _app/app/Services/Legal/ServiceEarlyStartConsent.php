<?php

declare(strict_types=1);

namespace App\Services\Legal;

/**
 * The buyer's express request that a bought service starts before the withdrawal period ends (LEG-03-0095): the words the buyer
 * ticks, kept on the order as the proof of what was asked. Without the tick the whole service is paid back on a withdrawal.
 */
final readonly class ServiceEarlyStartConsent
{
    public function text(string $locale): string
    {
        return (string) __('consumer_rights.service_early_start.consent', [], $locale);
    }
}
