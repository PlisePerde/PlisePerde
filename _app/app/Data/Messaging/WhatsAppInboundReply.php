<?php

declare(strict_types=1);

namespace App\Data\Messaging;

/**
 * A short answer a person sent to the shop's WhatsApp number: a tapped quick reply or a typed word.
 */
final readonly class WhatsAppInboundReply
{
    public function __construct(public string $messageId, public string $sender, public string $text) {}
}
