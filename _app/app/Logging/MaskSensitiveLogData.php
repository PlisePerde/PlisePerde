<?php

declare(strict_types=1);

namespace App\Logging;

use App\Services\Security\NetworkAddress;
use App\Services\Security\PersonalDataMask;
use Monolog\LogRecord;
use Monolog\Processor\ProcessorInterface;
use Throwable;

/**
 * Masks secrets and personal data before a record reaches any log handler (GVN-13, MON-02).
 */
final class MaskSensitiveLogData implements ProcessorInterface
{
    private const string MASK = PersonalDataMask::HIDDEN;

    private const string EMAIL_PATTERN = '/[A-Za-z0-9._%+\-]+@[A-Za-z0-9.\-]+\.[A-Za-z]{2,}/';

    /**
     * A phone number inside free text (SEC-92, BLD-48): a Turkish mobile number written with or without separators, or any
     * international number written with a leading plus. Order numbers, amounts, dates and identifiers match neither shape.
     */
    private const string PHONE_PATTERN = '/(?<![\w.+\-])(?:\+\d{10,15}|(?:(?:\+|00)?90[ .\-]?(?=\(?5)|0)?[ .\-]?\(?5\d{2}\)?[ .\-]?\d{3}[ .\-]?\d{2}[ .\-]?\d{2}|(?:\+\d{1,3}|0)[ .\-]?\(?\d{3}\)?[ .\-]?\d{3}[ .\-]?\d{2}[ .\-]?\d{2}|\+[1-9]\d{0,2}(?:[ \-]?\(?\d{1,4}\)?){2,6})(?![\w\-]|\.\d)/';

    /** An IBAN written in free text, with or without spaces: two letters, two check digits and 11 to 30 further characters. */
    private const string IBAN_PATTERN = '/\b[A-Z]{2}\d{2}(?:[ ]?[A-Z0-9]{4}){2,7}(?:[ ]?[A-Z0-9]{1,3})?\b/';

    /** A run of 32 or more URL-safe characters is a candidate for a token, a signature or a secret; isOpaqueToken() decides. */
    private const string TOKEN_PATTERN = '/[A-Za-z0-9_\-]{32,}/';

    private const int SLUG_MIN_WORDS = 3;

    private const int SLUG_MAX_WORD_LENGTH = 12;

    /** Keys are ASCII identifiers, so a locale-blind ASCII fold is correct here. */
    private const string UPPER = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';

    private const string LOWER = 'abcdefghijklmnopqrstuvwxyz';

    /** @var list<string> */
    private const array SENSITIVE_KEYS = [
        'password', 'password_confirmation', 'token', 'secret', 'authorization', 'api_key', 'apikey',
        'card_number', 'cardnumber', 'card', 'pan', 'cvv', 'cvc', 'iban', 'tckn', 'national_id', 'phone', 'email', 'cookie', 'otp', 'signature', 'credential', 'credentials', 'private_key',
        // Postal addresses and raw provider payloads (SEC-91).
        'address', 'address_line', 'address_line1', 'address_line2', 'street', 'postal_code', 'directions', 'line1', 'line2', 'payload', 'raw_body', 'raw_response', 'response_body',
    ];

    public function __invoke(LogRecord $record): LogRecord
    {
        return $record->with(message: $this->redactText($record->message), context: $this->mask($record->context), extra: $this->mask($record->extra));
    }

    /**
     * @param  array<array-key, mixed>  $data
     * @return array<array-key, mixed>
     */
    private function mask(array $data): array
    {
        foreach ($data as $key => $value) {
            if (is_string($key) && $this->isAddressKey($key) && is_string($value)) {
                $data[$key] = NetworkAddress::anonymise($value);

                continue;
            }

            if (is_string($key) && $this->isSensitive($key)) {
                $data[$key] = $this->maskedValue($key, $value);

                continue;
            }

            if (is_array($value)) {
                $data[$key] = $this->mask($value);
            } elseif (is_string($value)) {
                $data[$key] = $this->redactText($value);
            } elseif ($value instanceof Throwable) {
                $data[$key] = $this->describe($value);
            }
        }

        return $data;
    }

    /**
     * An e-mail address or phone number stays recognisable in its partial form (SEC-92); everything else sensitive is hidden.
     */
    private function maskedValue(string $key, mixed $value): string
    {
        if (! is_string($value)) {
            return self::MASK;
        }

        $normalised = $this->normalised($key);

        return match (true) {
            $normalised === 'email' || str_ends_with($normalised, '_email') => PersonalDataMask::email($value),
            $normalised === 'phone' || str_ends_with($normalised, '_phone') => PersonalDataMask::phone($value),
            default => self::MASK,
        };
    }

    /**
     * E-mail addresses, phone numbers and long opaque tokens inside free text (messages, exception messages) never reach a log (KVKK/GDPR, ADR 0028).
     */
    public function redactText(string $text): string
    {
        $text = preg_replace_callback(self::EMAIL_PATTERN, static fn (array $match): string => PersonalDataMask::email($match[0]), $text) ?? $text;
        $text = preg_replace(self::IBAN_PATTERN, self::MASK, $text) ?? $text;
        $text = preg_replace_callback(self::PHONE_PATTERN, static fn (array $match): string => PersonalDataMask::phone($match[0]), $text) ?? $text;

        return preg_replace_callback(self::TOKEN_PATTERN, fn (array $run): string => $this->isOpaqueToken($run[0]) ? self::MASK : $run[0], $text) ?? $text;
    }

    /**
     * A token mixes letters and digits and does not read as words: a long slug or file name (letters and digits in short hyphen-separated
     * words) and a run of letters alone stay readable, so debugging a missing page or file is still possible.
     */
    private function isOpaqueToken(string $run): bool
    {
        if (preg_match('/\d/', $run) !== 1 || preg_match('/[A-Za-z]/', $run) !== 1) {
            return false;
        }

        $words = explode('-', $run);

        return count($words) < self::SLUG_MIN_WORDS || array_any($words, static fn (string $word): bool => strlen($word) > self::SLUG_MAX_WORD_LENGTH);
    }

    /**
     * An exception object carries its message into the log unredacted, so it is written as text: class, redacted message and place.
     */
    private function describe(Throwable $exception): string
    {
        return $exception::class.': '.$this->redactText($exception->getMessage()).' at '.$exception->getFile().':'.$exception->getLine();
    }

    private function isAddressKey(string $key): bool
    {
        $normalised = strtr(str_replace('-', '_', $key), self::UPPER, self::LOWER);

        return $normalised === 'ip' || str_ends_with($normalised, '_ip') || str_ends_with($normalised, 'ip_address');
    }

    private function normalised(string $key): string
    {
        return preg_replace('/[^a-z0-9_]/', '', strtr(str_replace('-', '_', $key), self::UPPER, self::LOWER)) ?? '';
    }

    private function isSensitive(string $key): bool
    {
        $normalised = $this->normalised($key);

        return array_any(
            self::SENSITIVE_KEYS,
            static fn (string $sensitive): bool => $normalised === $sensitive || str_ends_with($normalised, '_'.$sensitive),
        );
    }
}
