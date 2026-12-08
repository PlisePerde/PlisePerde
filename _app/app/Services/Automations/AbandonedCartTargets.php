<?php

declare(strict_types=1);

namespace App\Services\Automations;

use App\Contracts\SmsProvider;
use App\Contracts\WhatsAppProvider;
use App\Services\Messaging\ConsentPreferences;
use App\Services\Messaging\SmsProviders;
use App\Services\Messaging\WhatsAppProviders;
use App\Settings\AutomationSettings;
use stdClass;

/**
 * The channels that can carry an abandoned-cart message to this checkout, in the order of `automations.abandoned_cart_channel_order`
 * (ADR-0074). A channel needs a contact detail and a switched-on driver; whether the person agreed is the consent gate's decision.
 */
final readonly class AbandonedCartTargets
{
    private const array KNOWN = ['email', 'sms', 'whatsapp'];

    public function __construct(private AutomationSettings $settings, private ConsentPreferences $preferences, private SmsProviders $sms, private WhatsAppProviders $whatsApp) {}

    /**
     * @return list<AbandonedCartTarget>
     */
    public function for(stdClass $checkout): array
    {
        $targets = [];

        foreach ($this->order() as $channel) {
            $target = $this->target($channel, $checkout);

            if ($target instanceof AbandonedCartTarget) {
                $targets[] = $target;
            }
        }

        return $targets;
    }

    /**
     * @return list<string>
     */
    public function order(): array
    {
        $order = array_values(array_unique(array_filter(array_map(strval(...), $this->settings->abandoned_cart_channel_order), static fn (string $channel): bool => in_array($channel, self::KNOWN, true))));

        return $order === [] ? ['email'] : $order;
    }

    private function target(string $channel, stdClass $checkout): ?AbandonedCartTarget
    {
        if ($channel === 'email') {
            $email = is_string($checkout->contact_email) ? $checkout->contact_email : null;
            $key = $this->preferences->recipientKey('email', $email);

            return $email !== null && $key !== null ? new AbandonedCartTarget('email', $email, $key) : null;
        }

        $provider = $channel === 'sms' ? $this->sms->active() : $this->whatsApp->active();

        if (! $provider instanceof SmsProvider && ! $provider instanceof WhatsAppProvider) {
            return null;
        }

        $key = $this->preferences->recipientKey($channel, is_string($checkout->contact_phone) ? $checkout->contact_phone : null);

        return $key === null ? null : new AbandonedCartTarget($channel, $key, $key);
    }
}
