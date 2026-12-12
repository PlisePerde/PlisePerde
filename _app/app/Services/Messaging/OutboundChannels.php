<?php

declare(strict_types=1);

namespace App\Services\Messaging;

use App\Settings\MessagingSettings;
use Throwable;

/**
 * Whether a channel may send at all: `messaging.mail_enabled`, `sms_enabled`, `whatsapp_enabled`, `push_enabled` (BLD-06, ADR-0800). This is also
 * what `ops:disable-outbound` closes before a restore rehearsal (BCK-11).
 */
final readonly class OutboundChannels
{
    private const array SWITCHES = ['email' => 'mail_enabled', 'sms' => 'sms_enabled', 'whatsapp' => 'whatsapp_enabled', 'push' => 'push_enabled'];

    public const string CLOSED = 'channel_disabled';

    /**
     * When the settings cannot be read (database down) the channel stays open, so the alert about that outage can leave.
     */
    public function isOpen(string $channel): bool
    {
        $switch = self::SWITCHES[$channel] ?? null;

        if ($switch === null) {
            return true;
        }

        try {
            return (bool) app(MessagingSettings::class)->{$switch};
        } catch (Throwable $exception) {
            report($exception);

            return true;
        }
    }
}
