<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Enums\QueueName;
use App\Exceptions\Identity\OtpThrottledException;
use App\Exceptions\Messaging\OtpDeliveryException;
use App\Services\Reviews\ReviewAccess;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Sends the SMS code of the guest review form in the background (RD-M3-019): the form answers at once and the same way for every
 * pair, so neither the time it takes nor a delivery error tells whether an order exists. A pair that matched nothing queues the
 * same job with no recipient.
 */
final class SendReviewAccessCode implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public int $timeout = 45;

    /** Asking again is a button away; a retry storm would only send more codes. */
    public int $tries = 1;

    public function __construct(public readonly ?string $recipient, public readonly string $locale, public readonly ?string $ip)
    {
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

    public function handle(ReviewAccess $access): void
    {
        if ($this->recipient === null) {
            return;
        }

        try {
            $access->sendCode($this->recipient, $this->locale, $this->ip);
        } catch (OtpThrottledException) {
            // The form already limits how often a pair may ask; an older code stays usable.
        } catch (OtpDeliveryException $exception) {
            // The code is withdrawn by the sender and the failure is in the message log; staff see it, the guest can ask again.
            report($exception);
        }
    }
}
