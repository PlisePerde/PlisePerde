<?php

declare(strict_types=1);

namespace App\Services\Reviews;

/**
 * Hides e-mail addresses, web addresses and phone numbers in customer words shown on the public pages and in their JSON-LD (C-002).
 * The stored text is untouched, so a moderator still sees what was written and can redact it for good (YRM-41); the visible mask is the
 * same "•••" that the redaction check accepts.
 */
final class ContactDetailMask
{
    private const string MARKER_OPEN = "\u{E000}";

    private const string MARKER_CLOSE = "\u{E001}";

    private const string EMAIL = '/[\p{L}\p{N}._%+\-]+@[\p{L}\p{N}\-]+(?:\.[\p{L}\p{N}\-]+)*\.\p{L}{2,}/u';

    private const string WEB_ADDRESS = '~(?:https?://|www\.)[^\s<>"\']+~iu';

    private const string PHONE = '/(?<![\p{N}])\+?\d[\d\s().\-]{7,}\d(?![\p{N}])/u';

    private const string SPELLED_EMAIL = '/[\p{L}\p{N}._%+\-]+\s*[\[(]\s*(?:at|@)\s*[\])]\s*[\p{L}\p{N}\-]+(?:\s*[\[(]?\s*(?:dot|nokta)\s*[\])]?\s*[\p{L}\p{N}\-]+)+/iu';

    public static function apply(?string $text): ?string
    {
        if ($text === null || $text === '') {
            return $text;
        }

        $mask = config()->string('reviews.contact_mask');
        $kept = [];
        $text = self::setAside($text, $kept);
        $text = (string) preg_replace([self::EMAIL, self::SPELLED_EMAIL, self::WEB_ADDRESS, self::bareAddress()], $mask, $text);
        $text = (string) preg_replace_callback(self::PHONE, static fn (array $match): string => self::digits($match[0]) >= config()->integer('reviews.mask_phone_min_digits') ? $mask : $match[0], $text);

        return strtr((string) preg_replace(self::spelledNumber(), $mask, $text), $kept);
    }

    /**
     * Swaps dates and order numbers for markers made of private-use characters, so the phone pattern cannot read them as a number.
     *
     * @param  array<string, string>  $kept  marker => original text
     */
    private static function setAside(string $text, array &$kept): string
    {
        foreach (config()->array('reviews.unmasked_number_patterns') as $pattern) {
            $text = (string) preg_replace_callback((string) $pattern, static function (array $match) use (&$kept): string {
                $marker = self::MARKER_OPEN.count($kept).self::MARKER_CLOSE;
                $kept[$marker] = $match[0];

                return $marker;
            }, $text);
        }

        return $text;
    }

    private static function bareAddress(): string
    {
        $suffixes = implode('|', array_map(static fn (string $suffix): string => preg_quote($suffix, '/'), config()->array('reviews.masked_domain_suffixes')));

        return '/(?<![\p{L}\p{N}@.\-])[\p{L}\p{N}\-]+(?:\.[\p{L}\p{N}\-]+)*\.(?:'.$suffixes.')(?![\p{L}\p{N}])(?:\/[^\s<>"\']*)?/iu';
    }

    private static function spelledNumber(): string
    {
        $words = implode('|', array_map(static fn (string $word): string => preg_quote($word, '/'), config()->array('reviews.spelled_digit_words')));
        $least = config()->integer('reviews.mask_phone_min_digits');

        return '/(?<![\p{L}])(?:'.$words.')(?![\p{L}])(?:[\s,.\-]+(?:'.$words.')(?![\p{L}])){'.max(0, $least - 1).',}/iu';
    }

    private static function digits(string $run): int
    {
        return strlen((string) preg_replace('/\D/', '', $run));
    }
}
