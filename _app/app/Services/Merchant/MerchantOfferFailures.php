<?php

declare(strict_types=1);

namespace App\Services\Merchant;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * The list of offers the Merchant API refused (TK-1373, ADR-0692): kept in `merchant_offer_failures` until the offer is accepted,
 * changed or leaves the feed. The first `merchant.api.offer_retry.immediate_attempts` refusals are tried again at the next run; after
 * that the wait grows exponentially up to a ceiling, so a refused offer is not sent over and over. A changed offer is tried at once.
 */
final readonly class MerchantOfferFailures
{
    private const int MESSAGE_LENGTH = 500;

    /**
     * @return array<string, array{content_hash: string, message: string, attempts: int, next_retry_at: string}> by offer id
     */
    public function forFeed(string $feedKey): array
    {
        $rows = [];

        foreach (DB::table('merchant_offer_failures')->where('feed_key', $feedKey)->get(['offer_id', 'content_hash', 'message', 'attempts', 'next_retry_at']) as $row) {
            $rows[(string) $row->offer_id] = ['content_hash' => (string) $row->content_hash, 'message' => (string) $row->message, 'attempts' => (int) $row->attempts, 'next_retry_at' => (string) $row->next_retry_at];
        }

        return $rows;
    }

    /**
     * Whether this content was refused before and its next try is not due yet.
     *
     * @param  array{content_hash: string, message: string, attempts: int, next_retry_at: string}|null  $failure
     */
    public function isWaiting(?array $failure, string $hash): bool
    {
        return $failure !== null && $failure['content_hash'] === $hash && CarbonImmutable::parse($failure['next_retry_at'], 'UTC')->isFuture();
    }

    /**
     * Records one more refusal of the offer and when it may be tried again.
     *
     * @return int tries so far
     */
    public function record(string $feedKey, string $offerId, string $hash, string $message): int
    {
        $now = now();
        $existing = DB::table('merchant_offer_failures')->where('feed_key', $feedKey)->where('offer_id', $offerId)->first(['attempts', 'first_failed_at', 'content_hash']);
        $attempts = $existing === null || $existing->content_hash !== $hash ? 1 : (int) $existing->attempts + 1;

        DB::table('merchant_offer_failures')->upsert([[
            'feed_key' => $feedKey, 'offer_id' => $offerId, 'content_hash' => $hash, 'message' => mb_substr($message, 0, self::MESSAGE_LENGTH), 'attempts' => $attempts,
            'first_failed_at' => $existing === null || $existing->content_hash !== $hash ? $now : $existing->first_failed_at, 'last_failed_at' => $now, 'next_retry_at' => $this->retryAt($attempts),
        ]], ['feed_key', 'offer_id'], ['content_hash', 'message', 'attempts', 'first_failed_at', 'last_failed_at', 'next_retry_at']);

        return $attempts;
    }

    /**
     * Forgets every refusal of the feed except those of the given offers (accepted, or left the feed).
     *
     * @param  list<string>  $stillFailing
     */
    public function keepOnly(string $feedKey, array $stillFailing): void
    {
        DB::table('merchant_offer_failures')->where('feed_key', $feedKey)->whereNotIn('offer_id', $stillFailing)->delete();
    }

    /**
     * @return list<array{offer: string, message: string, attempts: int, first_failed_at: string, next_retry_at: string}>
     */
    public function list(string $feedKey): array
    {
        return array_values(DB::table('merchant_offer_failures')->where('feed_key', $feedKey)->orderBy('first_failed_at')->orderBy('id')->limit(max(1, config()->integer('merchant.api.max_errors_kept')))
            ->get(['offer_id', 'message', 'attempts', 'first_failed_at', 'next_retry_at'])
            ->map(static fn (object $row): array => ['offer' => (string) $row->offer_id, 'message' => (string) $row->message, 'attempts' => (int) $row->attempts, 'first_failed_at' => (string) $row->first_failed_at, 'next_retry_at' => (string) $row->next_retry_at])->all());
    }

    private function retryAt(int $attempts): CarbonImmutable
    {
        $retry = 'merchant.api.offer_retry.';
        $beyond = $attempts - config()->integer($retry.'immediate_attempts');

        if ($beyond <= 0) {
            return CarbonImmutable::now();
        }

        $seconds = min(config()->integer($retry.'max_seconds'), config()->integer($retry.'base_seconds') * config()->integer($retry.'factor') ** ($beyond - 1));

        return CarbonImmutable::now()->addSeconds($seconds);
    }
}
