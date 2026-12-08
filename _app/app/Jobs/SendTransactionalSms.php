<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Enums\OrderStatus;
use App\Enums\QueueName;
use App\Exceptions\Messaging\DeliveryDeferredException;
use App\Exceptions\Messaging\PermanentDeliveryException;
use App\Services\Messaging\SmsSender;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;

/**
 * One transactional SMS from the queue (BLD-36, queues-scheduler "Sessiz saat ertelemesi"). Inside the quiet hours it is
 * released until they end and its condition is checked again; a temporary carrier failure is retried with growing waits;
 * a permanent one has already been recorded by the sender. The payload holds a phone number, so it is encrypted.
 */
final class SendTransactionalSms implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public int $timeout = 45;

    /** Waiting out the quiet hours releases the job, which counts as a try. */
    public int $tries = 6;

    public int $maxExceptions = 4;

    /**
     * @param  array<string, string>  $variables
     * @param  string  $reference  the persistent message key (BLD-46)
     * @param  bool  $unlessCancelled  the text is no longer true once the order is cancelled
     */
    public function __construct(
        public readonly string $templateKey,
        public readonly string $locale,
        public readonly string $phone,
        public readonly array $variables,
        public readonly string $reference,
        public readonly ?int $orderId = null,
        public readonly ?string $timezone = null,
        public readonly bool $unlessCancelled = false,
    ) {
        $this->onQueue(QueueName::Notifications->value);
    }

    /**
     * @return list<int>
     */
    public function backoff(): array
    {
        return [60, 300, 1800];
    }

    public function handle(SmsSender $sender): void
    {
        if ($this->unlessCancelled && $this->orderId !== null && DB::table('orders')->where('id', $this->orderId)->value('status') === OrderStatus::Cancelled->value) {
            return;
        }

        try {
            $sender->send($this->templateKey, $this->locale, $this->phone, $this->variables, $this->orderId, $this->reference, $this->timezone);
        } catch (DeliveryDeferredException $exception) {
            $this->release(max(1, (int) now()->diffInSeconds($exception->resumeAt)));
        } catch (PermanentDeliveryException) {
            // The reason is on the message log row; trying again would only repeat it (BLD-49).
        }
    }
}
