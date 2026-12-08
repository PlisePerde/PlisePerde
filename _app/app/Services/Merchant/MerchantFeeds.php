<?php

declare(strict_types=1);

namespace App\Services\Merchant;

use App\Contracts\MerchantFeedDriver;
use App\Data\Merchant\FeedDefinition;
use App\Data\Merchant\FeedResult;
use App\Exceptions\Regions\FxRateUnavailableException;
use App\Jobs\RefreshMerchantFeed;
use App\Settings\IntegrationSettings;
use App\Settings\SeoSettings;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Runs the Merchant feeds: which ones may be produced, when one is due, the build, the hand-over to the drivers and the
 * status shown in the panel (GMC-10, GMC-17, §3.1). A zone cannot be switched on before its VAT mode is decided (Q-15), so the
 * EUR and USD feeds are produced exactly while their zones are active and wait otherwise. The file is always written; the Merchant
 * API only adds to it and its failure never loses the file (merchant-center.md §3.2).
 */
final readonly class MerchantFeeds
{
    /** Seconds a queued refresh may wait before it counts as lost and may be queued again. */
    private const int QUEUED_SECONDS = 900;

    /** A file this many intervals old counts as late. */
    private const int LATE_AFTER_INTERVALS = 2;

    public const string SKIP_ZONE_INACTIVE = 'zone_inactive';

    public const string SKIP_CURRENCY_MISMATCH = 'currency_mismatch';

    public function __construct(
        private MerchantFeedBuilder $builder,
        private MerchantFeedDriver $driver,
        private MerchantApiDriver $api,
        private SeoSettings $seo,
        private IntegrationSettings $integrations,
    ) {}

    public function isEnabled(): bool
    {
        return $this->seo->merchant_center_enabled && trim((string) $this->integrations->merchant_center_id) !== '';
    }

    /**
     * @return array<string, FeedDefinition>
     */
    public function definitions(): array
    {
        $definitions = [];

        /** @var array<string, array{country: string, locale: string, currency: string, zone: string}> $feeds */
        $feeds = config('merchant.feeds');

        foreach ($feeds as $key => $feed) {
            $definitions[$key] = new FeedDefinition($key, $feed['country'], $feed['locale'], $feed['currency'], $feed['zone']);
        }

        return $definitions;
    }

    /**
     * Why a feed is not produced, or null when it may be.
     */
    public function skipReason(FeedDefinition $feed): ?string
    {
        $currency = DB::table('zones')->where('code_key', $feed->zoneKey)->where('is_active', true)->value('currency_code');

        if ($currency === null) {
            return self::SKIP_ZONE_INACTIVE;
        }

        return $currency === $feed->currency ? null : self::SKIP_CURRENCY_MISMATCH;
    }

    /**
     * Whether any feed file has been written so far; before the first one there is nothing a settings change could make stale.
     */
    public function hasGenerated(): bool
    {
        return array_any(array_keys($this->definitions()), fn (string $key): bool => $this->status($key) !== null);
    }

    public function isDue(FeedDefinition $feed): bool
    {
        $status = $this->status($feed->key);

        return $status === null || CarbonImmutable::parse($status['generated_at'])->addHours(max(1, $this->seo->merchant_feed_interval_hours))->lessThanOrEqualTo(now());
    }

    /**
     * The panel's reading of a feed that may be produced: `failed` after a run that threw, `late` when the file is older
     * than twice its interval, `current` otherwise, null before the first file.
     */
    public function freshness(FeedDefinition $feed): ?string
    {
        if ($this->lastError($feed->key) !== null) {
            return 'failed';
        }

        $status = $this->status($feed->key);

        if ($status === null) {
            return null;
        }

        return CarbonImmutable::parse($status['generated_at'])->addHours(self::LATE_AFTER_INTERVALS * max(1, $this->seo->merchant_feed_interval_hours))->isPast() ? 'late' : 'current';
    }

    /**
     * Producible feeds that are late or failed.
     */
    public function troubled(): int
    {
        if (! $this->isEnabled()) {
            return 0;
        }

        return count(array_filter($this->definitions(), fn (FeedDefinition $feed): bool => $this->skipReason($feed) === null && in_array($this->freshness($feed), ['late', 'failed'], true)));
    }

    /**
     * Builds and publishes the feeds that may be produced and are due (or all of them when forced).
     *
     * @return list<string> keys of the feeds written
     */
    public function refresh(bool $force = false): array
    {
        if (! $this->isEnabled()) {
            return [];
        }

        $written = [];

        foreach ($this->definitions() as $key => $feed) {
            if ($this->skipReason($feed) !== null || (! $force && ! $this->isDue($feed))) {
                continue;
            }

            if ($this->attempt($feed)) {
                $written[] = $key;
            }
        }

        return $written;
    }

    /**
     * Queues every producible feed after a change that its rows depend on, or for "refresh now". A feed already waiting is not
     * queued twice; `$delaySeconds` lets a burst of changes end before the run. Inside a transaction nothing is queued until it
     * commits, so a rolled-back change leaves no trace.
     */
    public function queue(?int $delaySeconds = null): void
    {
        if (! $this->isEnabled()) {
            return;
        }

        DB::afterCommit(function () use ($delaySeconds): void {
            foreach ($this->definitions() as $key => $feed) {
                if ($this->skipReason($feed) === null && Cache::add($this->queuedKey($key), true, self::QUEUED_SECONDS)) {
                    RefreshMerchantFeed::dispatch($key)->delay($delaySeconds ?? config()->integer('merchant.event_delay_seconds'));
                }
            }
        });
    }

    /**
     * Whether a queued refresh of this feed is still waiting or running.
     */
    public function isQueued(string $key): bool
    {
        return Cache::has($this->queuedKey($key));
    }

    /**
     * @return bool false when the run failed (the error is remembered), so the queued job can try again later
     */
    public function runQueued(string $key): bool
    {
        // Cleared first: a change that arrives while building queues the next run.
        Cache::forget($this->queuedKey($key));
        $feed = $this->definitions()[$key] ?? null;

        if ($feed !== null && $this->isEnabled() && $this->skipReason($feed) === null) {
            return $this->attempt($feed);
        }

        return true;
    }

    /**
     * Why the last run of a feed failed; the previous whole file keeps being served (GMC-17). Null after a successful run.
     *
     * @return array{at: string, message: string}|null
     */
    public function lastError(string $key): ?array
    {
        /** @var array{at: string, message: string}|null $error */
        $error = Cache::get($this->errorKey($key));

        return $error;
    }

    private function attempt(FeedDefinition $feed): bool
    {
        try {
            $this->refreshOne($feed);

            return true;
        } catch (FxRateUnavailableException $exception) {
            Log::warning('Merchant feed skipped, no exchange rate.', ['feed' => $feed->key, 'currency' => $feed->currency, 'message' => $exception->getMessage()]);
            $this->rememberError($feed->key, (string) __('admin.merchant.errors.no_rate', ['currency' => $feed->currency]));
        } catch (Throwable $exception) {
            report($exception);
            $this->rememberError($feed->key, (string) __('admin.merchant.errors.failed', ['type' => class_basename($exception)]));
        }

        return false;
    }

    private function rememberError(string $key, string $message): void
    {
        $error = ['at' => now()->toIso8601String(), 'message' => $message];
        Cache::forever($this->errorKey($key), $error);
        Cache::forever($this->historyKey($key), array_slice([$error, ...$this->errorHistory($key)], 0, config()->integer('merchant.retry.history_size')));
    }

    /**
     * The newest failed runs of a feed, newest first; unlike `lastError` a later success does not clear them (ADR-0402).
     *
     * @return list<array{at: string, message: string}>
     */
    public function errorHistory(string $key): array
    {
        /** @var list<array{at: string, message: string}> $history */
        $history = Cache::get($this->historyKey($key), []);

        return $history;
    }

    public function refreshOne(FeedDefinition $feed): void
    {
        $started = microtime(true);
        $result = $this->builder->build($feed);
        $this->driver->publish($feed, $result);
        Cache::forget($this->errorKey($feed->key));
        $this->sendToApi($feed, $result);

        Cache::forever($this->cacheKey($feed->key), [
            'generated_at' => now()->toIso8601String(),
            'rows' => count($result->rows),
            'excluded' => $result->excluded,
            'warnings' => $result->warnings,
            'seconds' => round(microtime(true) - $started, 2),
        ]);
    }

    private function sendToApi(FeedDefinition $feed, FeedResult $result): void
    {
        if (! $this->api->isConfigured()) {
            return;
        }

        try {
            $this->api->publish($feed, $result);
        } catch (Throwable $exception) {
            Log::warning('Merchant API hand-over failed; the feed file is unaffected.', ['feed' => $feed->key, 'message' => $exception->getMessage()]);
        }
    }

    /**
     * @return array{generated_at: string, rows: int, excluded: list<array{product: string, reason: string, id?: string}>, warnings?: list<array{product: string, reason: string, id?: string}>, seconds: float}|null
     */
    public function status(string $key): ?array
    {
        /** @var array{generated_at: string, rows: int, excluded: list<array{product: string, reason: string, id?: string}>, warnings?: list<array{product: string, reason: string, id?: string}>, seconds: float}|null $status */
        $status = Cache::get($this->cacheKey($key));

        return $status;
    }

    private function queuedKey(string $key): string
    {
        return 'merchant.feed.queued.'.$key;
    }

    private function historyKey(string $key): string
    {
        return 'merchant.feed.error_history.'.$key;
    }

    private function errorKey(string $key): string
    {
        return 'merchant.feed.error.'.$key;
    }

    private function cacheKey(string $key): string
    {
        return 'merchant.feed.'.$key;
    }
}
