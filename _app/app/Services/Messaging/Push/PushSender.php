<?php

declare(strict_types=1);

namespace App\Services\Messaging\Push;

use App\Enums\MessageLogStatus;
use App\Exceptions\Messaging\BrokenTemplateException;
use App\Exceptions\Messaging\PermanentDeliveryException;
use App\Models\AppDevice;
use App\Services\AppDevices\AppDeviceRegistrar;
use App\Services\Messaging\ConsentGate;
use App\Services\Messaging\MessageLogWriter;
use App\Services\Messaging\StaffTemplateAlert;
use RuntimeException;

/**
 * Sends one templated push to one phone: text first (a broken template stops here and tells the staff), then the channel gate,
 * then the push service; every attempt leaves a record in message_logs (BLD-48). A phone the service says is gone is switched off.
 */
final readonly class PushSender
{
    public function __construct(
        private PushTemplates $templates,
        private PushProviders $providers,
        private ConsentGate $gate,
        private StaffTemplateAlert $alert,
        private MessageLogWriter $log,
        private AppDeviceRegistrar $devices,
    ) {}

    /**
     * @param  array<string, scalar>  $variables
     * @param  string|null  $reference  the persistent message key (BLD-46) of this phone
     *
     * @throws PermanentDeliveryException
     * @throws RuntimeException when the push service could not take the message now
     */
    public function send(AppDevice $device, string $templateKey, string $locale, array $variables, ?string $url, ?int $orderId = null, ?string $reference = null): void
    {
        if ($this->log->alreadySent($reference)) {
            return;
        }

        try {
            $message = $this->templates->render($templateKey, $locale, $variables, $url);
        } catch (BrokenTemplateException $exception) {
            $this->record($device, $templateKey, $locale, $orderId, 'none', null, MessageLogStatus::Blocked, 'template_invalid:'.$exception->reason, $reference);
            $this->alert->notify('push:'.$templateKey);

            throw new PermanentDeliveryException($exception->getMessage(), 0, $exception);
        }

        $decision = $this->gate->transactional('push', $device->public_id);

        if (! $decision->allowed) {
            $this->record($device, $templateKey, $locale, $orderId, 'none', null, MessageLogStatus::Skipped, $decision->reason ?? 'gate', $reference);

            throw new PermanentDeliveryException('Gate refused the push: '.($decision->reason ?? 'gate'));
        }

        $provider = $this->providers->for($device->platform);

        if ($provider === null) {
            $this->record($device, $templateKey, $locale, $orderId, 'none', null, MessageLogStatus::Skipped, 'no_provider', $reference);

            throw new PermanentDeliveryException('No push service is set up for '.$device->platform->value);
        }

        $result = $provider->send($device, $message, $reference ?? 'push-'.hash('sha256', $templateKey.'|'.$device->public_id.'|'.microtime(true)));
        $this->record($device, $templateKey, $locale, $orderId, $provider->code(), $result->messageId, $result->accepted ? MessageLogStatus::Sent : MessageLogStatus::Failed, $result->errorCode, $reference);

        if ($result->tokenInvalid) {
            $this->devices->disable($device, 'token_invalid');

            throw new PermanentDeliveryException('The phone no longer takes notifications: '.$result->errorCode);
        }

        if (! $result->accepted) {
            throw $result->retryable ? new RuntimeException('Push service error '.$result->errorCode) : new PermanentDeliveryException('Push service refused: '.$result->errorCode);
        }
    }

    private function record(AppDevice $device, string $templateKey, string $locale, ?int $orderId, string $provider, ?string $providerMessageId, MessageLogStatus $status, ?string $error, ?string $dedupKey): void
    {
        $this->log->write([
            'channel' => 'push', 'purpose' => 'transactional', 'template_key' => $templateKey, 'locale' => $locale, 'recipient_key' => null, 'recipient_masked' => $device->platform->value.':…'.substr($device->token_hash, 0, 6),
            'user_id' => $device->user_id, 'order_id' => $orderId, 'provider' => $provider, 'provider_message_id' => $providerMessageId, 'status' => $status->value, 'error_code' => $error, 'sent_at' => $status === MessageLogStatus::Sent ? now() : null,
        ], $dedupKey);
    }
}
