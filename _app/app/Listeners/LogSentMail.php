<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Services\Messaging\EmailMessageLog;
use App\Services\Messaging\Mail\OutgoingMail;
use App\Services\Messaging\Mail\OutgoingMailTracker;
use App\Services\Messaging\Templates\TemplateTexts;
use Illuminate\Mail\Events\MessageSent;
use Symfony\Component\Mime\Email;
use Throwable;

/**
 * Writes every message we send to message_logs (BLD-47): template, language, the version of the staff text it carried, kind, masked recipient, status. The body is never
 * stored (BLD-48). Admin test sends and templates that log themselves (abandoned cart) are skipped. Registered by event
 * discovery only: a second registration would write every row twice.
 */
final readonly class LogSentMail
{
    public function __construct(private OutgoingMailTracker $tracker, private EmailMessageLog $log, private TemplateTexts $texts) {}

    public function handle(MessageSent $event): void
    {
        $message = $event->sent->getOriginalMessage();
        $mail = $message instanceof Email ? $this->tracker->find($message) : null;

        if (! $mail instanceof OutgoingMail || $mail->templateKey === null || $mail->loggedElsewhere || $mail->isTest) {
            return;
        }

        try {
            $this->log->write($mail->purpose, $mail->templateKey, $mail->locale, $mail->recipient, ['status' => 'sent', 'error_code' => null, 'sent_at' => now(), 'template_version' => $this->texts->activeVersion($mail->templateKey, $mail->locale)], $mail->dedupKey, $mail->orderPublicId);
        } catch (Throwable $exception) {
            // The message has left: a failing log must not make the caller send it again.
            report($exception);
        }
    }
}
