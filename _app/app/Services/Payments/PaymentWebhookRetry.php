<?php

declare(strict_types=1);

namespace App\Services\Payments;

use App\Contracts\PaymentProvider;
use App\Enums\WebhookEventStatus;
use Closure;
use Illuminate\Support\Facades\DB;
use stdClass;
use Throwable;

/**
 * Takes up the stored payment notifications that arrived before their payment record was written (or whose handling
 * failed) once their wait is over (queues-scheduler, webhook inbox). Each row is claimed by moving its next attempt on,
 * so two runs never handle the same one. A row left `received` (the process died before it was handled) is taken up after a
 * stale period with the same backoff; after the last wait it becomes a dead letter (`failed`, no next attempt).
 */
final readonly class PaymentWebhookRetry
{
    private const int BATCH = 50;

    private const string STALE_RECEIVED = 'stale_received';

    public function __construct(private PaymentWebhookInbox $inbox) {}

    /**
     * @return int rows taken up
     */
    public function retryDue(): int
    {
        return $this->retryFailed() + $this->retryStaleReceived();
    }

    private function retryFailed(): int
    {
        $rows = DB::table('payment_webhook_events')->where('status', WebhookEventStatus::Failed->value)->whereNotNull('next_attempt_at')
            ->where('next_attempt_at', '<=', now())->orderBy('id')->limit(self::BATCH)->get(['id', 'provider', 'next_attempt_at']);

        return $this->take($rows, fn (stdClass $row): bool => $this->claim((int) $row->id, (string) $row->next_attempt_at));
    }

    private function retryStaleReceived(): int
    {
        $staleMinutes = config()->integer('payments.webhook_stale_received_minutes');
        $deadAfter = count(config()->array('payments.webhook_retry_minutes')) + 1;
        $rows = DB::table('payment_webhook_events')->where('status', WebhookEventStatus::Received->value)
            ->where('received_at', '<=', now()->subMinutes($staleMinutes))
            ->where(fn ($query) => $query->whereNull('next_attempt_at')->orWhere('next_attempt_at', '<=', now()))
            ->orderBy('id')->limit(self::BATCH)->get(['id', 'provider', 'attempt_count', 'next_attempt_at']);

        return $this->take($rows, function (stdClass $row) use ($staleMinutes, $deadAfter): bool {
            $claimed = DB::table('payment_webhook_events')->where('id', $row->id)->where('status', WebhookEventStatus::Received->value)
                ->where('attempt_count', $row->attempt_count);

            if ((int) $row->attempt_count >= $deadAfter) {
                $claimed->update(['status' => WebhookEventStatus::Failed->value, 'next_attempt_at' => null, 'last_error' => self::STALE_RECEIVED]);

                return false;
            }

            return $claimed->update(['attempt_count' => (int) $row->attempt_count + 1, 'next_attempt_at' => now()->addMinutes($staleMinutes)]) === 1;
        });
    }

    /**
     * @param  iterable<stdClass>  $rows
     * @param  Closure(stdClass): bool  $claim
     * @return int rows taken up
     */
    private function take(iterable $rows, Closure $claim): int
    {
        $taken = 0;

        foreach ($rows as $row) {
            $class = config()->array('payments.providers')[$row->provider] ?? null;
            $provider = is_string($class) ? app($class) : null;

            if (! $provider instanceof PaymentProvider || ! $claim($row)) {
                continue;
            }

            try {
                $this->inbox->replay($provider, (int) $row->id);
            } catch (Throwable $exception) {
                // The failure is already on the row; the next run or the provider's resend takes it up again.
                report($exception);
            }

            $taken++;
        }

        return $taken;
    }

    private function claim(int $id, string $due): bool
    {
        return DB::table('payment_webhook_events')->where('id', $id)->where('next_attempt_at', $due)
            ->update(['next_attempt_at' => null]) === 1;
    }
}
