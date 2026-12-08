<?php

declare(strict_types=1);

namespace App\Services\Social;

use App\Contracts\SocialFeedProvider;
use App\Data\Social\SocialMediaItem;
use App\Exceptions\Social\SocialFeedException;
use App\Jobs\RefreshInstagramFeed;
use App\Settings\IntegrationSettings;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * The Instagram feed of the storefront (ICR-66..ICR-68): cached for the minutes of the setting, and an empty list whenever the feed
 * is not configured or never could be read, so a page never breaks; a later failure keeps the posts of the last good read. A failure is logged without any credential and remembered briefly.
 * The last success and the last failure are kept for the integrations status card (ICR-70).
 */
final readonly class InstagramFeed
{
    private const int REFRESH_LOCK_SECONDS = 30;

    private const string ITEMS_KEY = 'social_feed.instagram.items';

    private const string LAST_GOOD_KEY = 'social_feed.instagram.last_good';

    private const string STATUS_KEY = 'social_feed.instagram.status';

    public function __construct(private SocialFeedProvider $provider, private IntegrationSettings $integrations, private InstagramAlerts $alerts) {}

    /**
     * The feed is on when the account id and the token are both filled; there is no separate switch.
     */
    public function isConfigured(): bool
    {
        return trim((string) $this->integrations->instagram_user_id) !== '' && trim((string) $this->integrations->instagram_access_token) !== '';
    }

    /**
     * @return list<SocialMediaItem>
     */
    public function items(int $limit): array
    {
        if (! $this->isConfigured()) {
            return [];
        }

        $rows = Cache::get(self::ITEMS_KEY);

        if (! is_array($rows)) {
            // A visitor's page never waits for the Graph API: the read is queued and this request shows no feed (S5-073).
            RefreshInstagramFeed::dispatch();

            $rows = Cache::get(self::ITEMS_KEY);
        }

        if (! is_array($rows)) {
            return [];
        }

        $items = array_values(array_filter(array_map(SocialMediaItem::fromArray(...), $rows)));

        return array_slice($items, 0, $limit);
    }

    /**
     * Reads the Graph API when no posts are cached (the queued job and the scheduled warm-up call this); a refresh already
     * running makes this a no-op, so many callers never reach the API at once.
     */
    public function warm(): void
    {
        if (! $this->isConfigured() || Cache::has(self::ITEMS_KEY)) {
            return;
        }

        Cache::lock(self::ITEMS_KEY.':refresh', self::REFRESH_LOCK_SECONDS)->get(function (): void {
            $this->refresh();
        });
    }

    private function refresh(): void
    {
        try {
            $rows = array_map(static fn (SocialMediaItem $item): array => $item->toArray(), $this->provider->recentMedia(config()->integer('social_feed.fetch_limit')));
        } catch (SocialFeedException $exception) {
            Log::warning('Instagram feed could not be read.', ['reason' => $exception->getMessage(), 'expired' => $exception->expired]);
            if ($exception->expired && $this->status()['state'] !== 'expired') {
                $this->alerts->expired();
            }

            $this->remember(['state' => $exception->expired ? 'expired' : 'error', 'last_success_at' => $this->status()['last_success_at'], 'last_error_at' => now()->toIso8601String()]);
            // The posts of the last good read stay on the page while the API fails; only a feed that never worked is empty.
            Cache::put(self::ITEMS_KEY, Cache::get(self::LAST_GOOD_KEY, []), now()->addMinutes(config()->integer('social_feed.failure_cache_minutes')));

            return;
        }

        $this->remember(['state' => 'connected', 'last_success_at' => now()->toIso8601String(), 'last_error_at' => $this->status()['last_error_at']]);
        Cache::put(self::ITEMS_KEY, $rows, now()->addMinutes(max(1, $this->integrations->instagram_cache_minutes)));
        Cache::forever(self::LAST_GOOD_KEY, $rows);
    }

    /**
     * @return array{state: string, last_success_at: ?string, last_error_at: ?string}
     */
    public function status(): array
    {
        $saved = Cache::get(self::STATUS_KEY);
        $status = is_array($saved) ? $saved : ['state' => 'pending', 'last_success_at' => null, 'last_error_at' => null];

        return ['state' => $this->isConfigured() ? (string) $status['state'] : 'not_connected', 'last_success_at' => $status['last_success_at'], 'last_error_at' => $status['last_error_at']];
    }

    /**
     * @param  array{state: string, last_success_at: ?string, last_error_at: ?string}  $status
     */
    private function remember(array $status): void
    {
        Cache::forever(self::STATUS_KEY, $status);
    }

    /**
     * Drops the cached posts so the next page view reads them again (used after the credentials change).
     */
    public function forget(): void
    {
        Cache::forget(self::ITEMS_KEY);
        // Posts of the account that was connected before must not come back through a failing new one.
        Cache::forget(self::LAST_GOOD_KEY);
    }
}
