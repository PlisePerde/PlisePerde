<?php

declare(strict_types=1);

namespace App\Data\Notifications;

use Carbon\CarbonInterface;

/**
 * One stored notification as the header bell prints it: plain text, never markup.
 */
final readonly class InboxEntry
{
    public function __construct(
        public string $id,
        public string $title,
        public ?string $body,
        public bool $unread,
        public ?CarbonInterface $createdAt,
        public ?string $url,
    ) {}
}
