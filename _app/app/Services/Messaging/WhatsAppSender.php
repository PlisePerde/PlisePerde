<?php

declare(strict_types=1);

namespace App\Services\Messaging;

use App\Contracts\WhatsAppProvider;
use App\Enums\MessageLogStatus;
use App\Exceptions\Messaging\DeliveryDeferredException;
use App\Exceptions\Messaging\PermanentDeliveryException;
use App\Exceptions\Messaging\WhatsAppConfigurationException;
use Carbon\CarbonImmutable;
use RuntimeException;

/**
 * Sends an approved WhatsApp template: the consent gate first (commercial messages stay blocked until the İYS scope is confirmed,
 * IYS-05), then Meta's approval of that template in that language (BLD-08), then the provider. Every attempt leaves a masked
 * record in message_logs. A missing account configuration or approval is permanent for this attempt; transport trouble can be retried.
 */
final readonly class WhatsAppSender
{
    public function __construct(private WhatsAppProviders $providers, private WhatsAppTemplateApprovals $approvals, private ConsentGate $gate, private MessageLogWriter $log, private StaffTemplateAlert $alert) {}

    /**
     * @param  string  $purpose  transactional or commercial
     * @param  list<string>  $parameters  body values in the order of the template's placeholders
     *
     * @throws PermanentDeliveryException
     * @throws DeliveryDeferredException inside quiet hours: nothing is logged or sent, the caller tries again later
     * @throws RuntimeException when the provider could not take the message now
     */
    public function send(string $templateKey, string $locale, string $phone, string $purpose, array $parameters, ?int $orderId = null, ?string $reference = null, ?string $timezone = null): void
    {
        if ($this->log->alreadySent($reference)) {
            return;
        }

        $decision = $purpose === 'commercial' ? $this->gate->commercial('whatsapp', $phone, null, $timezone) : $this->gate->transactional('whatsapp', $phone, null, $timezone);

        if ($decision->allowed && $decision->sendAt instanceof CarbonImmutable) {
            throw new DeliveryDeferredException($decision->sendAt);
        }

        if (! $decision->allowed) {
            $this->record($templateKey, $purpose, $locale, $phone, $orderId, 'none', null, MessageLogStatus::Skipped, $decision->reason ?? 'gate', $reference);

            throw new PermanentDeliveryException('Gate refused the message: '.($decision->reason ?? 'gate'));
        }

        $provider = $this->providers->active();

        if (! $provider instanceof WhatsAppProvider) {
            $this->record($templateKey, $purpose, $locale, $phone, $orderId, 'none', null, MessageLogStatus::Skipped, 'no_provider', $reference);

            throw new PermanentDeliveryException('The WhatsApp channel is switched off');
        }

        if (! $this->approvals->isApproved($templateKey, $locale)) {
            $this->record($templateKey, $purpose, $locale, $phone, $orderId, $provider->code(), null, MessageLogStatus::Skipped, 'template_not_approved', $reference);
            // BLD-09: the staff who manage templates hear about an unapproved or rejected one.
            $this->alert->notify('whatsapp:'.$templateKey.':'.$locale);

            throw new PermanentDeliveryException('WhatsApp template "'.$templateKey.'" is not approved for '.$locale);
        }

        try {
            $result = $provider->sendTemplate($phone, $templateKey, config()->array('whatsapp.languages')[$locale] ?? throw new PermanentDeliveryException('No WhatsApp language is mapped for '.$locale), $parameters, $reference ?? 'wa-'.hash('sha256', $templateKey.'|'.$phone.'|'.microtime(true)));
        } catch (WhatsAppConfigurationException $exception) {
            $this->record($templateKey, $purpose, $locale, $phone, $orderId, $provider->code(), null, MessageLogStatus::Failed, 'not_configured', $reference);

            throw new PermanentDeliveryException($exception->getMessage(), 0, $exception);
        }

        $this->record($templateKey, $purpose, $locale, $phone, $orderId, $provider->code(), $result->messageId, $result->accepted ? MessageLogStatus::Sent : MessageLogStatus::Failed, $result->errorCode, $reference);

        if (! $result->accepted) {
            throw $result->retryable ? new RuntimeException('WhatsApp error '.$result->errorCode) : new PermanentDeliveryException('WhatsApp refused: '.$result->errorCode);
        }
    }

    private function record(string $templateKey, string $purpose, string $locale, string $phone, ?int $orderId, string $provider, ?string $providerMessageId, MessageLogStatus $status, ?string $error, ?string $dedupKey): void
    {
        $this->log->write([
            'channel' => 'whatsapp', 'purpose' => $purpose, 'template_key' => $templateKey, 'locale' => $locale, 'recipient_key' => $purpose === 'commercial' ? $phone : null, 'recipient_masked' => NotificationTemplates::mask($phone),
            'order_id' => $orderId, 'provider' => $provider, 'provider_message_id' => $providerMessageId, 'status' => $status->value, 'error_code' => $error, 'sent_at' => $status === MessageLogStatus::Sent ? now() : null,
        ], $dedupKey);
    }
}
