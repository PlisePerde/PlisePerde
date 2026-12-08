<?php

declare(strict_types=1);

namespace App\Services\Messaging;

use App\Contracts\SmsProvider;
use App\Enums\MessageLogStatus;
use App\Exceptions\Identity\OtpThrottledException;
use App\Exceptions\Messaging\OtpDeliveryException;
use App\Mail\OtpCodeMail;
use App\Services\Identity\OtpService;
use App\Services\Identity\PhoneNormalizer;
use App\Services\Messaging\Mail\MailDispatcher;
use App\Settings\GeneralSettings;
use App\Settings\MessagingSettings;
use App\Settings\SecuritySettings;
use Throwable;

/**
 * Issues a one-time code and hands it to the person (CP-11). The code is made first (rate limits apply), delivered second; a
 * code that could not be delivered is withdrawn so it cannot be guessed later. SMS needs sending switched on, a carrier set up and
 * `messaging.sms_otp_enabled`; OTP messages are transactional and never go through the marketing filter (IYS-04).
 */
final readonly class OtpDelivery
{
    public function __construct(private OtpService $otp, private SmsProviders $sms, private MessagingSettings $messaging, private SecuritySettings $security, private GeneralSettings $general, private OutboundChannels $channels, private MailDispatcher $mail, private MessageLogWriter $log, private PhoneNormalizer $phones) {}

    /**
     * Whether the shop can send a code by text message at all right now: sending on, a carrier set up and SMS codes switched on.
     */
    public function smsIsOpen(): bool
    {
        return (bool) $this->messaging->sms_otp_enabled && $this->sms->active() instanceof SmsProvider;
    }

    /**
     * @param  string  $recipient  the e-mail address or the E.164 phone number
     *
     * @throws OtpDeliveryException
     * @throws OtpThrottledException
     */
    public function send(string $purpose, string $channel, string $recipient, string $locale, ?int $userId = null, ?string $ip = null, ?string $link = null): void
    {
        // MUS-38: a code by text message only goes to a number that can receive one.
        $emailClosed = $channel === 'email' && ! $this->channels->isOpen('email');
        $smsClosed = $channel === 'sms' && (! $this->smsIsOpen() || ! $this->phones->canReceiveSms($recipient));

        if ($emailClosed || $smsClosed) {
            throw OtpDeliveryException::channelUnavailable();
        }

        $code = $this->otp->issue($purpose, $channel, $recipient, $userId, $ip);

        if ($channel === 'email') {
            try {
                $left = $this->mail->send($recipient, new OtpCodeMail($locale, $code, $this->security->otp_ttl_minutes, $link));
            } catch (Throwable $exception) {
                report($exception);
                $this->otp->withdraw($purpose, 'email', $recipient);

                throw OtpDeliveryException::notDelivered();
            }

            if (! $left) {
                $this->otp->withdraw($purpose, 'email', $recipient);

                throw OtpDeliveryException::notDelivered();
            }

            return;
        }

        $this->sendSms($purpose, $recipient, $code, $locale);
    }

    private function sendSms(string $purpose, string $phone, string $code, string $locale): void
    {
        $provider = $this->sms->active();
        $reference = 'otp-'.hash('sha256', $purpose.'|'.$phone.'|'.microtime(true));
        $text = (string) __('mail.otp.sms', ['code' => $code, 'brand' => $this->general->brand_name, 'minutes' => $this->security->otp_ttl_minutes], $locale);
        $result = $provider?->send($phone, $text, $reference);

        $this->log->write([
            'channel' => 'sms', 'purpose' => 'transactional', 'template_key' => 'otp_code', 'locale' => $locale, 'recipient_key' => null,
            'recipient_masked' => NotificationTemplates::mask($phone), 'provider' => $provider?->code() ?? 'none', 'provider_message_id' => $result?->jobId,
            'status' => ($result?->accepted === true ? MessageLogStatus::Sent : MessageLogStatus::Failed)->value, 'error_code' => $result?->errorCode, 'sent_at' => $result?->accepted === true ? now() : null,
        ]);

        if ($result?->accepted !== true) {
            $this->otp->withdraw($purpose, 'sms', $phone);

            throw OtpDeliveryException::notDelivered();
        }
    }
}
