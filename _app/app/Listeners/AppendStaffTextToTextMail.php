<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Services\Messaging\NotificationTemplates;
use App\Services\Messaging\Templates\StaffTextBlock;
use Illuminate\Mail\Events\MessageSending;

/**
 * The plain-text part carries the text staff added to the template as well (CK-028), so both parts of the message say the same.
 * The HTML part gets it from the layout. A text that cannot be built leaves the message as it is.
 */
final readonly class AppendStaffTextToTextMail
{
    public function __construct(private NotificationTemplates $templates, private StaffTextBlock $block) {}

    public function handle(MessageSending $event): void
    {
        $text = $event->message->getTextBody();
        $mailable = $event->data['__laravel_mailable'] ?? null;

        if (! is_string($text) || ! is_string($mailable)) {
            return;
        }

        $key = $this->templates->keyFor($mailable);
        $added = $key === null ? null : $this->block->plainFor($key, (string) ($event->data['locale'] ?? app()->getLocale()), $event->data);

        if ($added !== null) {
            $event->message->text(rtrim($text)."\n\n".$added."\n");
        }
    }
}
