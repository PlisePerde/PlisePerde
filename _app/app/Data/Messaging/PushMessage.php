<?php

declare(strict_types=1);

namespace App\Data\Messaging;

/** What appears on the phone: a title, a line of text and the shop address to open when it is tapped. */
final readonly class PushMessage
{
    public function __construct(public string $title, public string $body, public ?string $url = null) {}
}
