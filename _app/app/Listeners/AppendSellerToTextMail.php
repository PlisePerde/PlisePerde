<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Services\Legal\SellerIdentity;
use Illuminate\Mail\Events\MessageSending;
use Throwable;

/**
 * The plain-text part of every e-mail closes with the same seller details as the HTML layout (TCB-07c, BLD-18), added here once
 * instead of in every template. Unreadable settings leave the message as it is.
 */
final class AppendSellerToTextMail
{
    public function handle(MessageSending $event): void
    {
        $text = $event->message->getTextBody();

        if (! is_string($text) || ! isset($event->data['__laravel_mailable'])) {
            return;
        }

        try {
            $lines = app(SellerIdentity::class)->lines((string) ($event->data['locale'] ?? app()->getLocale()));
        } catch (Throwable) {
            return;
        }

        if ($lines !== []) {
            $block = implode("\n", array_map(static fn (string $label, string $value): string => $label.': '.$value, array_keys($lines), $lines));
            $event->message->text(rtrim($text)."\n\n--\n".$block."\n");
        }
    }
}
