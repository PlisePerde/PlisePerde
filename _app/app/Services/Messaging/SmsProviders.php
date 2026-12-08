<?php

declare(strict_types=1);

namespace App\Services\Messaging;

use App\Contracts\SmsProvider;
use App\Services\Operations\LiveMode;
use App\Settings\MessagingSettings;
use InvalidArgumentException;
use RuntimeException;

/**
 * Picks the SMS driver from `messaging.sms_provider`. Without sending enabled or credentials, the shop uses no real carrier;
 * the fake driver never exists in production (its webhook secret is public).
 */
final readonly class SmsProviders
{
    public function __construct(private MessagingSettings $settings, private NetgsmSmsProvider $netgsm, private FakeSmsProvider $fake) {}

    public function active(): ?SmsProvider
    {
        if (! $this->settings->sms_enabled) {
            return null;
        }

        return match ($this->settings->sms_provider) {
            'netgsm' => $this->hasCredentials() && ! $this->refusedLive() ? $this->netgsm : null,
            'fake' => app()->isProduction() ? null : $this->fake,
            default => $this->unknown(),
        };
    }

    private function refusedLive(): bool
    {
        if (! LiveMode::refused($this->settings->netgsm_mode)) {
            return false;
        }

        report(new RuntimeException('Netgsm live mode is refused outside production (ENT-08).'));

        return true;
    }

    /**
     * A wrong setting must not turn every OTP or SMS request into a 500: report it for staff and send nothing.
     */
    private function unknown(): null
    {
        report(new InvalidArgumentException('Unknown SMS provider '.$this->settings->sms_provider));

        return null;
    }

    private function hasCredentials(): bool
    {
        return (string) $this->settings->netgsm_username !== '' && (string) $this->settings->netgsm_password !== '' && (string) $this->settings->sms_sender_header !== '';
    }
}
