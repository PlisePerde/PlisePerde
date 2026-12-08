<?php

declare(strict_types=1);

namespace App\Services\Identity;

use libphonenumber\NumberParseException;
use libphonenumber\PhoneNumberFormat;
use libphonenumber\PhoneNumberType;
use libphonenumber\PhoneNumberUtil;

/**
 * Turns any written phone number into E.164 (+905550000001) so one number is one account (CP-09, MUS-27).
 * A number without a country code uses the chosen country, else the site's default phone country (see PhoneDefaultCountry).
 */
final readonly class PhoneNormalizer
{
    public function __construct(private PhoneDefaultCountry $defaults) {}

    /**
     * Whether a number can receive a text message: a mobile one, or one of a country where mobile and landline cannot be
     * told apart (MUS-38).
     */
    public function isMobile(string $e164): bool
    {
        $util = PhoneNumberUtil::getInstance();

        try {
            $number = $util->parse($e164);
        } catch (NumberParseException) {
            return false;
        }

        return in_array($util->getNumberType($number), [PhoneNumberType::MOBILE, PhoneNumberType::FIXED_LINE_OR_MOBILE], true);
    }

    public function toE164(string $input, ?string $country = null): ?string
    {
        $text = trim($input);

        if ($text === '') {
            return null;
        }

        if (str_starts_with($text, '00')) {
            $text = '+'.substr($text, 2);
        }

        $util = PhoneNumberUtil::getInstance();

        try {
            $number = $util->parse($text, $country ?? $this->defaults->code());
        } catch (NumberParseException) {
            return null;
        }

        return $util->isValidNumber($number) ? $util->format($number, PhoneNumberFormat::E164) : null;
    }

    /**
     * Whether a stored E.164 number can receive a text message (MUS-37, MUS-38). Countries whose plan does not tell mobile from fixed
     * lines apart count as able; a number that is surely a fixed line, or not a phone number at all, does not.
     */
    public function canReceiveSms(string $e164): bool
    {
        $util = PhoneNumberUtil::getInstance();

        try {
            $number = $util->parse($e164);
        } catch (NumberParseException) {
            return false;
        }

        return $util->isValidNumber($number)
            && in_array($util->getNumberType($number), [PhoneNumberType::MOBILE, PhoneNumberType::FIXED_LINE_OR_MOBILE], true);
    }
}
