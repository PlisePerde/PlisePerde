<?php

declare(strict_types=1);

namespace App\Services\Messaging;

use App\Contracts\WhatsAppProvider;
use App\Settings\MessagingSettings;
use InvalidArgumentException;

/**
 * Picks the WhatsApp driver from `whatsapp.driver`. With the channel switched off (`messaging.whatsapp_enabled`) there is no driver.
 */
final readonly class WhatsAppProviders
{
    public function __construct(private MessagingSettings $settings, private MetaCloudWhatsAppProvider $meta, private FakeWhatsAppProvider $fake) {}

    public function active(): ?WhatsAppProvider
    {
        if (! $this->settings->whatsapp_enabled) {
            return null;
        }

        return match (config()->string('whatsapp.driver')) {
            'meta' => $this->meta,
            'fake' => app()->isProduction() ? null : $this->fake,
            default => throw new InvalidArgumentException('Unknown WhatsApp driver '.config()->string('whatsapp.driver')),
        };
    }

    /**
     * The driver the webhook talks to, even while sending is switched off, so Meta's handshake and late reports are still answered.
     */
    public function forWebhook(): WhatsAppProvider
    {
        return config()->string('whatsapp.driver') === 'fake' && ! app()->isProduction() ? $this->fake : $this->meta;
    }
}
