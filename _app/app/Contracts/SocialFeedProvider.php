<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Data\Social\SocialMediaItem;
use App\Exceptions\Social\SocialFeedException;

/**
 * A source of recent social posts (docs/02-architecture/integrations.md §2.8). Credentials come from the encrypted settings.
 */
interface SocialFeedProvider
{
    /**
     * @return list<SocialMediaItem> newest first
     *
     * @throws SocialFeedException when the source cannot be reached, answers unreadably or refuses the credential
     */
    public function recentMedia(int $limit): array;
}
