<?php

declare(strict_types=1);

namespace App\Services\Automations;

use App\Data\Automations\RecoveryCode;
use App\Enums\MessageLogStatus;
use App\Exceptions\Messaging\PermanentDeliveryException;
use App\Mail\AbandonedCartMail;
use App\Models\Cart;
use App\Services\Messaging\EmailMessageLog;
use App\Services\Messaging\Mail\MailDispatcher;
use App\Services\Messaging\MessageKey;
use App\Services\Messaging\RecipientTimezone;
use App\Services\Messaging\SmsSender;
use App\Services\Messaging\Unsubscribe;
use App\Services\Messaging\WhatsAppSender;
use App\Settings\GeneralSettings;

/**
 * Hands one abandoned-cart message to one channel (OTM-30…35). The consent gate has already said yes; the sender classes of SMS and
 * WhatsApp check it again and write their own message log, the mail goes through the one e-mail log writer. Failures surface as exceptions: a
 * {@see PermanentDeliveryException} will not work on that channel, anything else may be tried again.
 */
final readonly class AbandonedCartDelivery
{
    private const string TEMPLATE = 'abandoned_cart';

    private const string TEMPLATE_WITH_CODE = 'abandoned_cart_code';

    public function __construct(
        private AbandonedCheckouts $checkouts,
        private Unsubscribe $unsubscribe,
        private SmsSender $sms,
        private WhatsAppSender $whatsApp,
        private RecoveryOfferText $offer,
        private GeneralSettings $general,
        private MailDispatcher $mail,
        private EmailMessageLog $emailLog,
        private RecipientTimezone $zones,
    ) {}

    public function deliver(Cart $cart, AbandonedCartTarget $target, ?RecoveryCode $code, int $runId, string $dedupeKey): void
    {
        $locale = $cart->locale;
        $link = $this->checkouts->recoveryUrl($cart->id, $locale);
        $stop = $this->unsubscribe->url($target->channel, $target->recipientKey, $locale);

        match ($target->channel) {
            'email' => $this->sendMail($cart, $target, $locale, $link, $stop, $code, $runId, $dedupeKey),
            'sms' => $this->sms->send($code instanceof RecoveryCode ? self::TEMPLATE_WITH_CODE : self::TEMPLATE, $locale, $target->recipientKey, $this->variables($locale, $link, $stop, $code), null, $this->messageKey($dedupeKey, 'sms'), $this->zones->forUser($cart->user_id)),
            default => $this->whatsApp->send($code instanceof RecoveryCode ? self::TEMPLATE_WITH_CODE : self::TEMPLATE, $locale, $target->recipientKey, 'commercial', array_values($this->whatsAppParameters($locale, $link, $code)), null, $this->messageKey($dedupeKey, 'whatsapp'), $this->zones->forUser($cart->user_id)),
        };
    }

    private function sendMail(Cart $cart, AbandonedCartTarget $target, string $locale, string $link, string $stop, ?RecoveryCode $code, int $runId, string $dedupeKey): void
    {
        $key = $this->messageKey($dedupeKey, 'mail');

        if (! $this->mail->send($target->address, MessageKey::tag(new AbandonedCartMail($locale, $link, $stop, $code), $key))) {
            throw new PermanentDeliveryException('The e-mail gate held the abandoned cart message back');
        }

        $this->emailLog->write('commercial', self::TEMPLATE, $locale, $target->address, [
            'user_id' => $cart->user_id, 'status' => MessageLogStatus::Sent->value, 'sent_at' => now(), 'automation_run_id' => $runId,
        ], $key);
    }

    /**
     * @return array<string, string>
     */
    private function variables(string $locale, string $link, string $stop, ?RecoveryCode $code): array
    {
        return $this->whatsAppParameters($locale, $link, $code) + ['stop' => $stop];
    }

    /**
     * Brand, link and (with a code) value, code and end of validity: the placeholders of the WhatsApp template, in that order.
     *
     * @return array<string, string>
     */
    private function whatsAppParameters(string $locale, string $link, ?RecoveryCode $code): array
    {
        $parameters = ['brand' => $this->general->brand_name, 'link' => $link];

        if ($code instanceof RecoveryCode) {
            $parameters += ['value' => $this->offer->value($code, $locale), 'code' => $code->code, 'until' => $this->offer->until($code, $locale)];
        }

        return $parameters;
    }

    /**
     * The persistent key of one reminder on one channel (BLD-46); the run key already names the cart, the activity it
     * follows and the step.
     */
    private function messageKey(string $dedupeKey, string $channel): string
    {
        return $dedupeKey.':'.$channel;
    }
}
