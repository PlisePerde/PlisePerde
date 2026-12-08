<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Enums\QueueName;
use App\Exceptions\Identity\OtpThrottledException;
use App\Exceptions\Messaging\OtpDeliveryException;
use App\Services\Messaging\OtpDelivery;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Sends a login code in the background (S3-01-003): the sign-in page answers at once for a member and for a stranger alike, so the
 * time it takes to answer no longer tells whether an address has an account (MUS-60). The delivery withdraws a code it could not send
 * (OtpDelivery), and the visitor is told the same thing either way, so a refused or failed send ends quietly here. The payload
 * carries the address or number the code goes to, so the queue stores it encrypted.
 */
final class SendLoginCode implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public int $timeout = 45;

    /** A code that arrives late is worth less than none: the next request issues a fresh one. */
    public int $tries = 1;

    public function __construct(
        public readonly string $channel,
        public readonly string $recipient,
        public readonly string $locale,
        public readonly int $userId,
        public readonly ?string $ip,
    ) {
        $this->onQueue(QueueName::Notifications->value);
    }

    /**
     * Growing waits before another attempt (queues-scheduler, "Geri cekilme").
     *
     * @return list<int>
     */
    public function backoff(): array
    {
        return [10, 60, 300];
    }

    public function handle(OtpDelivery $delivery): void
    {
        try {
            $delivery->send('login', $this->channel, $this->recipient, $this->locale, $this->userId, $this->ip);
        } catch (OtpThrottledException|OtpDeliveryException) {
            // The visitor already saw the same message as for a stranger; nothing else to do.
        }
    }
}
