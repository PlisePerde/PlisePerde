<?php

declare(strict_types=1);

namespace App\Services\Social;

use App\Contracts\SocialFeedProvider;
use App\Data\Social\SocialMediaItem;
use App\Exceptions\Social\SocialFeedException;

/**
 * Posts held in memory for local work and tests; no network (TDA-07).
 */
final class FakeSocialFeedProvider implements SocialFeedProvider
{
    /** @var list<SocialMediaItem> */
    public array $items = [];

    public bool $fails = false;

    public bool $tokenExpired = false;

    public int $calls = 0;

    public function recentMedia(int $limit): array
    {
        $this->calls++;

        if ($this->tokenExpired) {
            throw SocialFeedException::expired();
        }

        if ($this->fails) {
            throw SocialFeedException::unreachable('fake source is down');
        }

        return array_slice($this->items, 0, $limit);
    }
}
