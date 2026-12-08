<?php

declare(strict_types=1);

namespace App\Services\Messaging;

/**
 * The one place that builds a click-to-chat address: the base address is `whatsapp.chat_url`, never a host typed into a view
 * or a class (S7-006), followed by the phone number in digits and, when given, the message text.
 */
final readonly class WhatsAppChatLink
{
    public function to(string $phoneE164, ?string $text = null): string
    {
        $link = config()->string('whatsapp.chat_url').preg_replace('/\D+/', '', $phoneE164);

        return $text === null ? $link : $link.'?text='.rawurlencode($text);
    }

    /**
     * Whether the number holds any digits, that is whether a chat can be opened at all.
     */
    public function canOpen(string $phoneE164): bool
    {
        return preg_replace('/\D+/', '', $phoneE164) !== '';
    }
}
