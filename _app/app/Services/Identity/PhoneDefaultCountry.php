<?php

declare(strict_types=1);

namespace App\Services\Identity;

use App\Services\Regions\RegionEstimator;
use App\Settings\RegionSettings;
use libphonenumber\PhoneNumberUtil;

/**
 * The country a phone number written without a country code belongs to when the person has not named one (MUS-35, ADR-0025):
 * the region the visitor chose on the site, else the setting `regions.default_phone_country`.
 */
final readonly class PhoneDefaultCountry
{
    public function __construct(private RegionSettings $settings, private RegionEstimator $region) {}

    public function code(): string
    {
        $chosen = $this->region->chosenCountry();

        return $chosen !== null && in_array($chosen, PhoneNumberUtil::getInstance()->getSupportedRegions(), true)
            ? $chosen
            : $this->settings->default_phone_country;
    }
}
