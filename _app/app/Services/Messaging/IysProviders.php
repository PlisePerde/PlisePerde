<?php

declare(strict_types=1);

namespace App\Services\Messaging;

use App\Contracts\IysProvider;
use App\Settings\MessagingSettings;
use InvalidArgumentException;

/**
 * Picks the İYS driver from `messaging.iys_provider` (IYS-12). With İYS off, or a driver whose account is not set up yet (the REST driver without its credentials and brand code),
 * there is no driver: events stay queued and the permission stays pending (IYS-15).
 */
final readonly class IysProviders
{
    public function __construct(private MessagingSettings $settings, private FakeIysProvider $fake, private IysRestProvider $rest) {}

    public function active(): ?IysProvider
    {
        if (! $this->settings->iys_enabled) {
            return null;
        }

        return match ($this->settings->iys_provider) {
            'fake' => app()->isProduction() ? null : $this->fake,
            'iys' => IysRestProvider::isConfigured($this->settings) ? $this->rest : null,
            null, '' => null,
            default => throw new InvalidArgumentException('Unknown İYS provider '.$this->settings->iys_provider),
        };
    }
}
