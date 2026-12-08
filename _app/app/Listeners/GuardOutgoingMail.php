<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Enums\MessageLogStatus;
use App\Services\Messaging\EmailMessageLog;
use App\Services\Messaging\Mail\MailRefusal;
use App\Services\Messaging\Mail\OutgoingMail;
use App\Services\Messaging\Mail\OutgoingMailPolicy;
use App\Services\Messaging\Mail\OutgoingMailTracker;
use App\Services\Messaging\MessageKey;
use App\Services\Messaging\NotificationTemplates;
use App\Services\Messaging\OrderReferenceHeader;
use App\Services\Messaging\StaffTemplateAlert;
use Illuminate\Mail\Events\MessageSending;
use Throwable;

/**
 * The last gate before any e-mail leaves (see {@see OutgoingMailPolicy}). A refused message is recorded with its reason
 * and, for a broken template, the staff who manage templates are told. Registered by event discovery only.
 */
final readonly class GuardOutgoingMail
{
    public function __construct(
        private OutgoingMailPolicy $policy,
        private OutgoingMailTracker $tracker,
        private NotificationTemplates $templates,
        private StaffTemplateAlert $alert,
        private EmailMessageLog $log,
    ) {}

    public function handle(MessageSending $event): ?bool
    {
        $mail = $this->describe($event);
        $this->tracker->remember($event->message, $mail);
        $refusal = $this->policy->refusal($event->message, $mail, $event->data);

        if (! $refusal instanceof MailRefusal) {
            return null;
        }

        if ($refusal->status instanceof MessageLogStatus) {
            $this->tracker->countRefusal();
        }

        $this->record($mail, $refusal);

        return false;
    }

    private function describe(MessageSending $event): OutgoingMail
    {
        $mailable = $event->data['__laravel_mailable'] ?? null;
        $key = is_string($mailable) ? $this->templates->keyFor($mailable) : null;

        return new OutgoingMail(
            templateKey: $key,
            purpose: $key === null ? 'transactional' : $this->templates->kind($key),
            locale: (string) ($event->data['locale'] ?? app()->getLocale()),
            recipient: ($event->message->getTo()[0] ?? null)?->getAddress(),
            dedupKey: MessageKey::read($event->message),
            loggedElsewhere: $key !== null && $this->templates->loggedElsewhere($key),
            isTest: $event->message->getHeaders()->has('X-Test-Send'),
            orderPublicId: OrderReferenceHeader::take($event->message),
        );
    }

    private function record(OutgoingMail $mail, MailRefusal $refusal): void
    {
        if (! $refusal->status instanceof MessageLogStatus || $mail->isTest) {
            return;
        }

        try {
            $this->log->write($mail->purpose, $mail->templateKey ?? 'unknown', $mail->locale, $mail->recipient, ['status' => $refusal->status->value, 'error_code' => $refusal->reason], $mail->dedupKey, $mail->orderPublicId);
        } catch (Throwable $exception) {
            report($exception);
        }

        if ($refusal->tellStaff) {
            $this->alert->notify($mail->templateKey ?? 'unknown');
        }
    }
}
