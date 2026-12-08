<?php

declare(strict_types=1);

namespace App\Data\Notifications;

/**
 * A short message for the member's notification list, independent of how the panel draws it. Its words and address are written in
 * the member's own language (ADR-0754) by whoever builds it.
 */
final readonly class CustomerNotice
{
    public function __construct(public string $title, public string $url, public string $actionLabel) {}
}
