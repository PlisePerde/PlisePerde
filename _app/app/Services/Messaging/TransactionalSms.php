<?php

declare(strict_types=1);

namespace App\Services\Messaging;

use App\Enums\MessageLogStatus;
use App\Jobs\SendTransactionalSms;
use App\Services\Identity\PhoneNormalizer;

/**
 * Queues the SMS that goes with a transactional e-mail (notifications.md §2). A message without a usable number is
 * recorded as skipped, so the log shows why no SMS went out.
 */
final readonly class TransactionalSms
{
    public function __construct(private PhoneNormalizer $phones, private MessageLogWriter $log, private SmsTemplates $templates) {}

    /**
     * @param  array<string, string>  $variables
     */
    public function queue(string $templateKey, string $locale, ?string $phone, array $variables, string $reference, ?int $orderId = null, ?string $timezone = null, bool $unlessCancelled = false): void
    {
        $number = $phone === null ? null : $this->phones->toE164($phone);

        if ($number === null) {
            $this->log->write([
                'channel' => 'sms', 'purpose' => $this->templates->kind($templateKey), 'template_key' => $templateKey, 'locale' => $locale, 'recipient_key' => null,
                'order_id' => $orderId, 'provider' => 'none', 'status' => MessageLogStatus::Skipped->value, 'error_code' => 'no_address',
            ], $reference);

            return;
        }

        SendTransactionalSms::dispatch($templateKey, $locale, $number, $variables, $reference, $orderId, $timezone, $unlessCancelled)->afterCommit();
    }
}
