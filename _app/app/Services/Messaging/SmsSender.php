<?php

declare(strict_types=1);

namespace App\Services\Messaging;

use App\Contracts\SmsProvider;
use App\Enums\MessageLogStatus;
use App\Exceptions\Messaging\BrokenTemplateException;
use App\Exceptions\Messaging\DeliveryDeferredException;
use App\Exceptions\Messaging\PermanentDeliveryException;
use App\Services\Identity\PhoneNormalizer;
use Carbon\CarbonImmutable;
use RuntimeException;

/**
 * Sends a templated SMS: text first (a broken template stops here and tells the staff), then the consent gate for the template's kind,
 * then the carrier; every attempt leaves a masked record in message_logs (BLD-48). Failures the carrier calls final are permanent, the
 * rest can be retried by the caller.
 */
final readonly class SmsSender
{
    public function __construct(private SmsTemplates $templates, private SmsProviders $providers, private ConsentGate $gate, private StaffTemplateAlert $alert, private MessageLogWriter $log, private PhoneNormalizer $phones) {}

    /**
     * @param  string  $phone  E.164 number
     * @param  array<string, scalar>  $variables
     * @param  string|null  $reference  the persistent message key (BLD-46): the same one is never sent twice
     *
     * @throws PermanentDeliveryException
     * @throws DeliveryDeferredException inside quiet hours: nothing is logged or sent, the caller tries again later
     * @throws RuntimeException when the carrier could not take the message now
     */
    public function send(string $templateKey, string $locale, string $phone, array $variables, ?int $orderId = null, ?string $reference = null, ?string $timezone = null): void
    {
        if ($this->log->alreadySent($reference)) {
            return;
        }

        $kind = $this->templates->kind($templateKey);

        if (! $this->phones->canReceiveSms($phone)) {
            $this->record($templateKey, $kind, $locale, $phone, $orderId, 'none', null, MessageLogStatus::Skipped, 'not_mobile', $reference);

            throw new PermanentDeliveryException('An SMS can only reach a mobile number');
        }

        try {
            $text = $this->templates->render($templateKey, $locale, $variables);
        } catch (BrokenTemplateException $exception) {
            $this->record($templateKey, $kind, $locale, $phone, $orderId, 'none', null, MessageLogStatus::Blocked, 'template_invalid:'.$exception->reason, $reference);
            $this->alert->notify('sms:'.$templateKey);

            throw new PermanentDeliveryException($exception->getMessage(), 0, $exception);
        }

        $decision = $kind === 'commercial' ? $this->gate->commercial('sms', $phone, null, $timezone) : $this->gate->transactional('sms', $phone, null, $timezone);

        if ($decision->allowed && $decision->sendAt instanceof CarbonImmutable) {
            throw new DeliveryDeferredException($decision->sendAt);
        }

        if (! $decision->allowed) {
            $this->record($templateKey, $kind, $locale, $phone, $orderId, 'none', null, MessageLogStatus::Skipped, $decision->reason ?? 'gate', $reference);

            throw new PermanentDeliveryException('Gate refused the message: '.($decision->reason ?? 'gate'));
        }

        $provider = $this->providers->active();

        if (! $provider instanceof SmsProvider) {
            $this->record($templateKey, $kind, $locale, $phone, $orderId, 'none', null, MessageLogStatus::Skipped, 'no_provider', $reference);

            throw new PermanentDeliveryException('No SMS carrier is switched on');
        }

        $result = $provider->send($phone, $text, $reference ?? 'sms-'.hash('sha256', $templateKey.'|'.$phone.'|'.microtime(true)));
        $this->record($templateKey, $kind, $locale, $phone, $orderId, $provider->code(), $result->jobId, $result->accepted ? MessageLogStatus::Sent : MessageLogStatus::Failed, $result->errorCode, $reference);

        if (! $result->accepted) {
            throw $result->retryable ? new RuntimeException('SMS carrier error '.$result->errorCode) : new PermanentDeliveryException('SMS carrier refused: '.$result->errorCode);
        }
    }

    private function record(string $templateKey, string $kind, string $locale, string $phone, ?int $orderId, string $provider, ?string $providerMessageId, MessageLogStatus $status, ?string $error, ?string $dedupKey): void
    {
        $this->log->write([
            'channel' => 'sms', 'purpose' => $kind, 'template_key' => $templateKey, 'locale' => $locale, 'recipient_key' => $kind === 'commercial' ? $phone : null, 'recipient_masked' => NotificationTemplates::mask($phone),
            'order_id' => $orderId, 'provider' => $provider, 'provider_message_id' => $providerMessageId, 'status' => $status->value, 'error_code' => $error, 'sent_at' => $status === MessageLogStatus::Sent ? now() : null,
        ], $dedupKey);
    }
}
