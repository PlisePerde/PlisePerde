<?php

declare(strict_types=1);

namespace App\Services\Identity;

use App\Services\Localization\TurkishText;
use libphonenumber\NumberParseException;
use libphonenumber\PhoneNumberUtil;
use Locale;

/**
 * The country list of the phone field: name in the page language and dial code, from libphonenumber's own region list (CP-09).
 * The chosen country decides how a number written without a country code is read; a stored number tells its own country.
 */
final readonly class PhoneCountries
{
    public function __construct(private PhoneDefaultCountry $defaults) {}

    /**
     * @return array<string, string> ISO region code => "Türkiye (+90)", sorted by name
     */
    public function options(?string $locale = null): array
    {
        $locale ??= app()->getLocale();
        $util = PhoneNumberUtil::getInstance();
        $names = [];

        foreach ($util->getSupportedRegions() as $region) {
            $name = Locale::getDisplayRegion('-'.$region, $locale);

            if (in_array($name, [false, '', $region], true)) {
                continue;
            }

            $names[$region] = $name;
        }

        $names = app(TurkishText::class)->sortLabels($names, $locale);

        $options = [];

        foreach ($names as $region => $name) {
            $options[$region] = $name.' (+'.$util->getCountryCodeForRegion($region).')';
        }

        return $options;
    }

    /**
     * The flag of a region as the two regional indicator letters every phone and Mac draws as a flag; no picture is loaded.
     */
    public function flag(string $region): string
    {
        $letters = str_split(strtoupper($region));

        return count($letters) === 2 && ctype_alpha($region)
            ? implode('', array_map(static fn (string $letter): string => mb_chr(0x1F1E6 + ord($letter) - ord('A')), $letters))
            : '';
    }

    /**
     * The country of a stored E.164 number, else the site's default phone country.
     */
    public function of(?string $e164): string
    {
        if ($e164 !== null && $e164 !== '') {
            try {
                $region = PhoneNumberUtil::getInstance()->getRegionCodeForNumber(PhoneNumberUtil::getInstance()->parse($e164));

                if (is_string($region)) {
                    return $region;
                }
            } catch (NumberParseException) {
                // A malformed stored number falls through to the default country.
            }
        }

        return $this->defaults->code();
    }
}
