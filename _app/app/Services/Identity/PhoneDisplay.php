<?php

declare(strict_types=1);

namespace App\Services\Identity;

use libphonenumber\NumberParseException;
use libphonenumber\PhoneNumberFormat;
use libphonenumber\PhoneNumberUtil;

/**
 * A stored E.164 number as people read it (MUS-42, translation.md section 6): national spelling for a number of the shop's phone
 * country, international spelling (with the country code) for any other. A value that is not a number is shown as is; links
 * (`tel:`, WhatsApp) keep the stored E.164 value.
 */
final readonly class PhoneDisplay
{
    public function __construct(private PhoneDefaultCountry $defaults) {}

    /**
     * A stored E.164 number as the phone input shows it: the national digits only, without the country code, trunk zero or spaces
     * (+905550000001 -> 5550000001); the country picker beside it carries the code.
     */
    public function forField(?string $phone): string
    {
        if ($phone === null || trim($phone) === '') {
            return '';
        }

        try {
            $number = PhoneNumberUtil::getInstance()->parse($phone, $this->defaults->code());
        } catch (NumberParseException) {
            return $phone;
        }

        return PhoneNumberUtil::getInstance()->isValidNumber($number) ? (string) $number->getNationalNumber() : $phone;
    }

    public function format(?string $phone): string
    {
        if ($phone === null || trim($phone) === '') {
            return '';
        }

        $util = PhoneNumberUtil::getInstance();

        try {
            $number = $util->parse($phone, $this->defaults->code());
        } catch (NumberParseException) {
            return $phone;
        }

        if (! $util->isValidNumber($number)) {
            return $phone;
        }

        $home = $util->getRegionCodeForNumber($number) === $this->defaults->code();

        return $util->format($number, $home ? PhoneNumberFormat::NATIONAL : PhoneNumberFormat::INTERNATIONAL);
    }
}
