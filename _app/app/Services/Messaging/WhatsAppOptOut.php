<?php

declare(strict_types=1);

namespace App\Services\Messaging;

use App\Data\Messaging\WhatsAppInboundReply;
use App\Services\Localization\TurkishText;

/**
 * "Stop these messages" answered on WhatsApp (IYS-18, IYS-19): one of the words of `whatsapp.opt_out_replies` ends the
 * commercial messages to that number at once. Any other text changes nothing.
 */
final readonly class WhatsAppOptOut
{
    public function __construct(private Unsubscribe $unsubscribe, private ConsentPreferences $preferences, private TurkishText $text) {}

    public function handle(WhatsAppInboundReply $reply): bool
    {
        $recipient = $this->preferences->recipientKey('whatsapp', '+'.ltrim($reply->sender, '+'));

        if ($recipient === null || ! $this->isOptOut($reply->text)) {
            return false;
        }

        $this->unsubscribe->withdraw('whatsapp', $recipient);

        return true;
    }

    private function isOptOut(string $text): bool
    {
        $given = $this->normalized($text);

        return array_any(config()->array('whatsapp.opt_out_replies'), fn (mixed $word): bool => $given === $this->normalized((string) $word));
    }

    /**
     * Case and accents removed, so "İPTAL", "iptal" and "Iptal" are the same answer.
     */
    private function normalized(string $text): string
    {
        return trim($this->text->fold($text), '.! ');
    }
}
