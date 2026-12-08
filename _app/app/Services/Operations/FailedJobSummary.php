<?php

declare(strict_types=1);

namespace App\Services\Operations;

use App\Services\Invoicing\ProviderMessageRedactor;
use Illuminate\Support\Str;

/**
 * What may be shown about a failed job: its class name and the first line of the error with personal data masked. The
 * payload itself is never shown, because it can hold personal data and one-time values.
 */
final class FailedJobSummary
{
    private const int ERROR_LENGTH = 300;

    /** Jobs that send something to a customer or change stored figures: doing them twice is noticed. */
    private const array NEEDS_CARE = [
        'ExportPersonalData', 'ImportPriceTableFile', 'SendEmailVerificationCode', 'SendLoginCode', 'SendPasswordResetLink',
        'SendReviewAccessCode', 'SendStaffPasswordResetLink', 'SendTransactionalSms', 'SendWelcomeMail',
    ];

    public static function jobName(string $payload): string
    {
        $decoded = json_decode($payload, true);
        $name = is_array($decoded) ? (string) ($decoded['displayName'] ?? '') : '';

        return $name === '' ? '?' : class_basename($name);
    }

    /**
     * The job in words; a class without a text of its own keeps its class name.
     */
    public static function title(string $payload): string
    {
        return self::text($payload, 'name') ?? self::jobName($payload);
    }

    public static function effect(string $payload): string
    {
        return self::text($payload, 'effect') ?? (string) __('order_ops.failed_jobs.unknown_effect');
    }

    /**
     * Whether trying again can reach a customer or an outside service a second time.
     */
    public static function needsCare(string $payload): bool
    {
        return in_array(self::jobName($payload), self::NEEDS_CARE, true);
    }

    private static function text(string $payload, string $part): ?string
    {
        $key = 'order_ops.failed_jobs.jobs.'.Str::snake(self::jobName($payload)).'.'.$part;

        return trans()->has($key) ? (string) __($key) : null;
    }

    public static function error(string $exception): string
    {
        return Str::limit(ProviderMessageRedactor::redact(trim(Str::before($exception, "\n"))), self::ERROR_LENGTH);
    }
}
