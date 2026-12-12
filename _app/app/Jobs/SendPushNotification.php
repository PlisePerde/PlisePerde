<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Enums\OrderStatus;
use App\Enums\QueueName;
use App\Exceptions\Messaging\PermanentDeliveryException;
use App\Models\AppDevice;
use App\Services\Messaging\Push\PushSender;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;

/**
 * One push to one phone from the queue. A temporary failure of the push service is retried with growing waits; a permanent
 * one has already been recorded by the sender. The payload holds no token, only the phone's row id.
 */
final class SendPushNotification implements ShouldQueue
{
    use Queueable;

    public int $timeout = 30;

    public int $tries = 4;

    public int $maxExceptions = 3;

    /**
     * @param  array<string, string>  $variables
     * @param  string  $reference  the persistent message key (BLD-46) of this phone
     * @param  bool  $unlessCancelled  the text is no longer true once the order is cancelled
     */
    public function __construct(
        public readonly int $deviceId,
        public readonly string $templateKey,
        public readonly string $locale,
        public readonly array $variables,
        public readonly ?string $url,
        public readonly string $reference,
        public readonly ?int $orderId = null,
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

    public function handle(PushSender $sender): void
    {
        $device = AppDevice::query()->reachable()->find($this->deviceId);

        if (! $device instanceof AppDevice) {
            return;
        }

        if ($this->unlessCancelled && $this->orderId !== null && DB::table('orders')->where('id', $this->orderId)->value('status') === OrderStatus::Cancelled->value) {
            return;
        }

        try {
            $sender->send($device, $this->templateKey, $this->locale, $this->variables, $this->url, $this->orderId, $this->reference);
        } catch (PermanentDeliveryException) {
            // The reason is on the message log row; trying again would only repeat it (BLD-49).
        }
    }
}
