<?php

declare(strict_types=1);

namespace App\Data\Notifications;

/**
 * A message for one member of staff, independent of how the panel draws it. The action is one link the message offers.
 */
final readonly class StaffNotice
{
    public function __construct(
        public string $title,
        public StaffNoticeLevel $level,
        public ?string $body = null,
        public ?string $actionLabel = null,
        public ?string $actionUrl = null,
    ) {}
}
