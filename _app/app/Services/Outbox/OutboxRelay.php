<?php

declare(strict_types=1);

namespace App\Services\Outbox;

use App\Contracts\OutboxHandler;
use App\Exceptions\Messaging\PermanentDeliveryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/**
 * Publishes pending outbox rows. A row is claimed with a lease by a conditional update, handled, then marked published
 * or released only by the holder of that lease; a crash before the mark means a safe repeat (SSY-02, SSY-03, AC-DB-14).
 * Rows whose topic has no handler are never claimed, so they keep their attempts and stay pending until one is registered.
 */
final readonly class OutboxRelay
{
    public const int MAX_ATTEMPTS = 8;

    public const int RETRY_BASE_SECONDS = 30;

    private const int ERROR_MAX_LENGTH = 480;

    /**
     * @param  array<string, OutboxHandler>  $handlers  topic => handler
     * @param  string|null  $eventId  deliver only this message (right after the commit that wrote it)
     * @return int rows published
     */
    public function run(array $handlers, int $limit = 100, ?string $eventId = null): int
    {
        $published = 0;
        $leaseSeconds = config()->integer('outbox.lease_seconds');

        $ids = DB::table('outbox_messages')->whereNull('published_at')->where('available_at', '<=', now())
            ->where('attempt_count', '<', self::MAX_ATTEMPTS)->whereIn('topic', array_keys($handlers))
            ->when($eventId !== null, static fn ($query) => $query->where('event_id', $eventId))
            ->orderBy('id')->limit($limit)->pluck('id');

        foreach ($ids as $id) {
            $token = Str::upper((string) Str::ulid());

            if (! $this->claim($id, $token, $leaseSeconds)) {
                continue;
            }

            $row = DB::table('outbox_messages')->where('id', $id)->firstOrFail();

            try {
                $handlers[(string) $row->topic]->handle((string) $row->event_id, (array) json_decode((string) $row->payload, true, 512, JSON_THROW_ON_ERROR));
            } catch (Throwable $exception) {
                // The failure reaches the error reporter as well as the row, so a message that keeps failing is seen.
                report($exception);
                $permanent = $exception instanceof PermanentDeliveryException;
                $error = Str::limit($exception->getMessage(), self::ERROR_MAX_LENGTH, '');
                $this->release($id, $token, $error, self::retryDelaySeconds((int) $row->attempt_count), $permanent);

                // The claim already counted this attempt, so the row read above includes it.
                if ($permanent || (int) $row->attempt_count >= self::MAX_ATTEMPTS) {
                    app(DeadOutboxAlert::class)->raise((int) $id, (string) $row->topic);
                }

                continue;
            } finally {
                // Mail and PDF handlers leave cyclic object graphs behind; freeing them per message keeps a long batch flat.
                gc_collect_cycles();
            }

            $published += DB::table('outbox_messages')->where('id', $id)->where('lease_token', $token)
                ->update(['published_at' => now(), 'lease_token' => null, 'lease_expires_at' => null, 'last_error' => null]);
        }

        return $published;
    }

    /**
     * Seconds to wait after the given (already counted) failed attempt: base × 2^attempt.
     */
    public static function retryDelaySeconds(int $attempt): int
    {
        return self::RETRY_BASE_SECONDS * (2 ** $attempt);
    }

    private function claim(int|string $id, string $token, int $leaseSeconds): bool
    {
        return DB::table('outbox_messages')->where('id', $id)->whereNull('published_at')->where('available_at', '<=', now())
            ->where('attempt_count', '<', self::MAX_ATTEMPTS)
            ->where(static function ($query): void {
                $query->whereNull('lease_expires_at')->orWhere('lease_expires_at', '<', now());
            })
            ->update(['lease_token' => $token, 'lease_expires_at' => now()->addSeconds($leaseSeconds), 'attempt_count' => DB::raw('attempt_count + 1')]) === 1;
    }

    /**
     * Fenced by the lease token: a worker whose lease expired and was taken over must not undo the new holder's lease.
     */
    private function release(int|string $id, string $token, string $error, int $retryInSeconds, bool $permanent): void
    {
        $changes = ['lease_token' => null, 'lease_expires_at' => null, 'last_error' => $error, 'available_at' => now()->addSeconds($retryInSeconds)];

        // A failure that can never succeed uses up every attempt at once (KUY-12).
        if ($permanent) {
            $changes['attempt_count'] = self::MAX_ATTEMPTS;
        }

        DB::table('outbox_messages')->where('id', $id)->where('lease_token', $token)->update($changes);
    }
}
