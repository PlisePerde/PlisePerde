<?php

declare(strict_types=1);

namespace App\Services\Social;

use App\Contracts\SocialFeedProvider;
use App\Data\Social\SocialMediaItem;
use App\Exceptions\Social\SocialFeedException;
use App\Settings\IntegrationSettings;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Reads the media of an Instagram professional account from the Meta Graph API (GET /{ig-user-id}/media) and normalizes it
 * (ICR-65). The token travels as a query value to Meta only; it is never part of an exception message or a log line. Verified
 * against recorded answers only; a first call with a real account is still needed.
 */
final readonly class InstagramGraphProvider implements SocialFeedProvider
{
    public function __construct(private IntegrationSettings $integrations) {}

    public function recentMedia(int $limit): array
    {
        $userId = trim((string) $this->integrations->instagram_user_id);
        $token = trim((string) $this->integrations->instagram_access_token);

        if ($userId === '' || $token === '') {
            throw SocialFeedException::unreachable('not configured');
        }

        $config = config()->array('social_feed.instagram');
        $url = rtrim((string) $config['base_url'], '/').'/'.$config['api_version'].'/'.rawurlencode($userId).'/media';

        try {
            $response = Http::timeout((int) $config['timeout_seconds'])->get($url, ['fields' => $config['fields'], 'limit' => $limit, 'access_token' => $token]);
        } catch (Throwable) {
            throw SocialFeedException::unreachable('connection failed');
        }

        if (! $response->successful()) {
            throw (int) $response->json('error.code') === (int) $config['expired_token_code'] ? SocialFeedException::expired() : SocialFeedException::unreachable('HTTP '.$response->status());
        }

        $rows = $response->json('data');

        if (! is_array($rows)) {
            throw SocialFeedException::unreachable('no data list in the answer');
        }

        $items = [];

        foreach ($rows as $row) {
            $item = is_array($row) ? $this->item($row) : null;

            if ($item instanceof SocialMediaItem) {
                $items[] = $item;
            }
        }

        return array_slice($items, 0, $limit);
    }

    /**
     * @param  array<array-key, mixed>  $row
     */
    private function item(array $row): ?SocialMediaItem
    {
        $type = match ($row['media_type'] ?? null) {
            'VIDEO' => SocialMediaItem::VIDEO,
            'CAROUSEL_ALBUM' => SocialMediaItem::CAROUSEL,
            'IMAGE' => SocialMediaItem::IMAGE,
            default => null,
        };
        $image = $type === SocialMediaItem::VIDEO ? ($row['thumbnail_url'] ?? null) : ($row['media_url'] ?? null);
        $permalink = $row['permalink'] ?? null;

        if ($type === null || ! is_string($image) || ! str_starts_with($image, 'https://') || ! is_string($permalink) || ! $this->isPostLink($permalink) || ! isset($row['id']) || ! is_scalar($row['id'])) {
            return null;
        }

        $caption = isset($row['caption']) && is_string($row['caption']) && trim($row['caption']) !== '' ? trim($row['caption']) : null;
        $at = isset($row['timestamp']) && is_string($row['timestamp']) ? $this->moment($row['timestamp']) : null;

        return new SocialMediaItem((string) $row['id'], $type, $image, $permalink, $caption, $at);
    }

    private function isPostLink(string $link): bool
    {
        $parts = parse_url($link);

        return is_array($parts) && ($parts['scheme'] ?? null) === 'https' && in_array($parts['host'] ?? '', config()->array('social_feed.permalink_hosts'), true);
    }

    private function moment(string $value): ?CarbonImmutable
    {
        try {
            return CarbonImmutable::parse($value);
        } catch (Throwable) {
            return null;
        }
    }
}
