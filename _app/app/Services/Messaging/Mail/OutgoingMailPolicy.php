<?php

declare(strict_types=1);

namespace App\Services\Messaging\Mail;

use App\Enums\MessageLogStatus;
use App\Services\Identity\EmailKey;
use App\Services\Localization\MissingTranslations;
use App\Services\Messaging\MessageLogWriter;
use App\Services\Messaging\OutboundChannels;
use App\Services\Messaging\TemplateProblems;
use App\Services\Messaging\Templates\TemplateStates;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Throwable;

/**
 * Whether one e-mail may leave, whatever code is sending it (BLD-06, BLD-13…15, BLD-28, BLD-34, BLD-46). The checks run in
 * the order of the send pipeline: channel, blocked address, repeat, template switch, language, required values, finished text.
 */
final readonly class OutgoingMailPolicy
{
    private const string OPERATOR_ALERT = 'backup_alert';

    private const array BLOCKING_REASONS = ['hard_bounce'];

    public function __construct(private OutboundChannels $channels, private TemplateRequirements $requirements, private MessageLogWriter $log, private MissingTranslations $missing, private TemplateStates $states) {}

    /**
     * @param  array<string, mixed>  $data  the view data of the message
     */
    public function refusal(Email $message, OutgoingMail $mail, array $data): ?MailRefusal
    {
        // A switched-off channel holds everything back except the operator's backup alert and the admin's own test send.
        if (! $this->channels->isOpen('email') && ! $mail->isTest && $mail->templateKey !== self::OPERATOR_ALERT) {
            return new MailRefusal(MessageLogStatus::Skipped, OutboundChannels::CLOSED);
        }

        if (! $this->dropBouncedRecipients($message)) {
            return new MailRefusal(MessageLogStatus::Skipped, 'suppressed');
        }

        // The admin's own test send goes through, so a broken template can be looked at.
        if ($mail->isTest) {
            return null;
        }

        if ($this->hasLeft($mail->dedupKey)) {
            return new MailRefusal(null, 'duplicate');
        }

        // A template a manager switched off (only courtesy and optional ones can be) is held back like a closed channel (CK-028).
        if ($mail->templateKey !== null && ! $this->states->isEnabled($mail->templateKey)) {
            return new MailRefusal(MessageLogStatus::Skipped, 'template_disabled');
        }

        if ($mail->templateKey !== null) {
            if (! $this->requirements->isReadyIn($mail->templateKey, $mail->locale)) {
                return new MailRefusal(MessageLogStatus::Blocked, 'blocked_missing_locale', true);
            }

            if ($this->requirements->missingVariable($mail->templateKey, $data) !== null) {
                return new MailRefusal(MessageLogStatus::Blocked, 'blocked_undefined_variable', true);
            }
        }

        $text = trim(html_entity_decode(strip_tags(($message->getHtmlBody() ?? '').' '.($message->getTextBody() ?? '').' '.$message->getSubject())));
        // DIL-13: a text the message's own language lacks stops it like any other broken template.
        $problem = TemplateProblems::find($text) ?? ($this->missing->current() === [] ? null : 'missing_language');

        return $problem === null ? null : new MailRefusal(MessageLogStatus::Failed, 'template_invalid:'.$problem, true);
    }

    /**
     * Addresses that bounced for good get nothing, transactional or not (BLD-34). They are taken off the message.
     *
     * @return bool false when nobody is left to receive it
     */
    private function dropBouncedRecipients(Email $message): bool
    {
        $recipients = [...$message->getTo(), ...$message->getCc(), ...$message->getBcc()];

        if ($recipients === []) {
            return true;
        }

        try {
            $blocked = DB::table('suppression_list')->where('channel', 'email')->whereIn('reason', self::BLOCKING_REASONS)
                ->whereIn('address_key', array_map(static fn (Address $address): string => EmailKey::of($address->getAddress()), $recipients))
                ->pluck('address_key')->all();
        } catch (Throwable $exception) {
            // Without the database the alert about the outage still has to leave.
            report($exception);

            return true;
        }

        if ($blocked === []) {
            return true;
        }

        $kept = static fn (array $list): array => array_values(array_filter($list, static fn (Address $address): bool => ! in_array(EmailKey::of($address->getAddress()), $blocked, true)));

        foreach (['To' => $kept($message->getTo()), 'Cc' => $kept($message->getCc()), 'Bcc' => $kept($message->getBcc())] as $header => $left) {
            $message->getHeaders()->remove($header);

            if ($left !== []) {
                $message->getHeaders()->addMailboxListHeader($header, $left);
            }
        }

        return $message->getTo() !== [] || $message->getCc() !== [] || $message->getBcc() !== [];
    }

    private function hasLeft(?string $dedupKey): bool
    {
        return $dedupKey !== null && $this->log->alreadySent($dedupKey);
    }
}
