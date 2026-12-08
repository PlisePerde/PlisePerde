<?php

declare(strict_types=1);

namespace App\Services\Messaging\Mail;

use App\Services\Messaging\EmailMessageLog;
use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\TransportInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\RawMessage;
use Throwable;

/**
 * Records a delivery the mail server refused or never answered (BLD-47). Laravel has no event for that, so the real
 * transport is wrapped; the failure still reaches the caller, which decides about a retry.
 */
final readonly class RecordingTransport implements TransportInterface
{
    private const string FAILED = 'transport_error';

    public function __construct(public TransportInterface $transport) {}

    public function send(RawMessage $message, ?Envelope $envelope = null): ?SentMessage
    {
        try {
            return $this->transport->send($message, $envelope);
        } catch (Throwable $exception) {
            $this->record($message);

            throw $exception;
        }
    }

    public function __toString(): string
    {
        return (string) $this->transport;
    }

    private function record(RawMessage $message): void
    {
        if (! $message instanceof Email) {
            return;
        }

        try {
            $mail = app(OutgoingMailTracker::class)->find($message);

            if ($mail === null || $mail->isTest) {
                return;
            }

            app(EmailMessageLog::class)->write($mail->purpose, $mail->templateKey ?? 'unknown', $mail->locale, $mail->recipient, ['status' => 'failed', 'error_code' => self::FAILED], $mail->dedupKey, $mail->orderPublicId);
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
