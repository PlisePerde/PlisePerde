<?php

declare(strict_types=1);

namespace App\Services\Merchant;

use App\Contracts\MerchantApiClient;
use App\Contracts\MerchantFeedDriver;
use App\Data\Merchant\FeedDefinition;
use App\Data\Merchant\FeedResult;
use App\Data\Merchant\MerchantApiAccount;
use App\Exceptions\Merchant\MerchantApiException;
use App\Services\Merchant\Api\MerchantProductInput;
use App\Settings\IntegrationSettings;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Stage 2 (merchant-center.md §3.2, Q-77): sends a built feed to the Merchant API, but only what changed since the last hand-over
 * (a hash per offer is kept in `merchant_offer_hashes`) and removes offers that left the feed. A product the API refuses stays "unsent" and is tried again
 * (at once for the first runs, then after a growing wait: `MerchantOfferFailures`); the refusal is kept in the database for the panel and never stops the other products or the feed file.
 */
final readonly class MerchantApiDriver implements MerchantFeedDriver
{
    public function __construct(private MerchantApiClient $client, private MerchantProductInput $inputs, private IntegrationSettings $integrations, private MerchantOfferFailures $failures) {}

    public function isConfigured(): bool
    {
        return $this->account() instanceof MerchantApiAccount;
    }

    public function publish(FeedDefinition $feed, FeedResult $result): void
    {
        $account = $this->account();

        if (! $account instanceof MerchantApiAccount) {
            return;
        }

        $known = $this->knownHashes($feed->key);
        $failed = $this->failures->forFeed($feed->key);
        $sent = [];
        $errors = [];
        $changed = 0;

        foreach ($result->rows as $row) {
            $input = $this->inputs->from($feed, $row);
            $offerId = (string) $input['offerId'];
            $hash = sha1((string) json_encode($input));

            if (($known[$offerId] ?? null) === $hash) {
                $sent[$offerId] = $hash;

                continue;
            }

            // A refused offer whose next try is not due stays unsent and listed, without another call.
            if ($this->failures->isWaiting($failed[$offerId] ?? null, $hash)) {
                $errors[] = ['offer' => $offerId, 'message' => $failed[$offerId]['message']];

                continue;
            }

            try {
                $this->client->insert($account, $input);
                $sent[$offerId] = $hash;
                $changed++;
            } catch (MerchantApiException $exception) {
                $this->failures->record($feed->key, $offerId, $hash, $exception->getMessage());
                $errors[] = ['offer' => $offerId, 'message' => $exception->getMessage()];
            }
        }

        $removed = 0;

        foreach (array_diff_key($known, $sent, array_column($result->rows, null, 'id')) as $offerId => $hash) {
            if ($this->failures->isWaiting($failed[(string) $offerId] ?? null, $hash)) {
                $sent[(string) $offerId] = $hash;
                $errors[] = ['offer' => (string) $offerId, 'message' => $failed[(string) $offerId]['message']];

                continue;
            }

            try {
                $this->client->delete($account, $feed->locale, $feed->country, (string) $offerId);
                $removed++;
            } catch (MerchantApiException $exception) {
                $sent[(string) $offerId] = $hash;
                $this->failures->record($feed->key, (string) $offerId, $hash, $exception->getMessage());
                $errors[] = ['offer' => (string) $offerId, 'message' => $exception->getMessage()];
            }
        }

        $this->rememberHashes($feed->key, $sent);
        $this->failures->keepOnly($feed->key, array_map(static fn (array $error): string => $error['offer'], $errors));
        Cache::forever($this->statusKey($feed->key), [
            'sent_at' => now()->toIso8601String(), 'sent' => $changed, 'removed' => $removed, 'failed' => count($errors),
            'errors' => array_slice($errors, 0, max(1, config()->integer('merchant.api.max_errors_kept'))),
        ]);
    }

    /**
     * @return array{sent_at: string, sent: int, removed: int, failed: int, errors: list<array{offer: string, message: string}>}|null
     */
    public function status(string $key): ?array
    {
        /** @var array{sent_at: string, sent: int, removed: int, failed: int, errors: list<array{offer: string, message: string}>}|null $status */
        $status = Cache::get($this->statusKey($key));

        return $status;
    }

    /**
     * Offers the API refused and that are still refused: how often, since when and when the next try is due.
     *
     * @return list<array{offer: string, message: string, attempts: int, first_failed_at: string, next_retry_at: string}>
     */
    public function failures(string $key): array
    {
        return $this->failures->list($key);
    }

    private function account(): ?MerchantApiAccount
    {
        return MerchantApiAccount::fromCredentials($this->integrations->merchant_api_credentials);
    }

    /**
     * @return array<string, string> offer id => content hash of what was last handed over
     */
    private function knownHashes(string $feedKey): array
    {
        return DB::table('merchant_offer_hashes')->where('feed_key', $feedKey)->pluck('content_hash', 'offer_id')->map(static fn (mixed $hash): string => (string) $hash)->all();
    }

    /**
     * @param  array<string, string>  $sent  offer id => content hash that is now at Google
     */
    private function rememberHashes(string $feedKey, array $sent): void
    {
        DB::transaction(function () use ($feedKey, $sent): void {
            DB::table('merchant_offer_hashes')->where('feed_key', $feedKey)->whereNotIn('offer_id', array_map(strval(...), array_keys($sent)))->delete();

            foreach (array_chunk(array_map(static fn (string $offerId, string $hash): array => ['feed_key' => $feedKey, 'offer_id' => $offerId, 'content_hash' => $hash, 'sent_at' => now()], array_map(strval(...), array_keys($sent)), $sent), 500) as $chunk) {
                DB::table('merchant_offer_hashes')->upsert($chunk, ['feed_key', 'offer_id'], ['content_hash', 'sent_at']);
            }
        });
    }

    private function statusKey(string $key): string
    {
        return 'merchant.api.status.'.$key;
    }
}
