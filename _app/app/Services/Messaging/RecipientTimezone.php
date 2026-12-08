<?php

declare(strict_types=1);

namespace App\Services\Messaging;

use App\Enums\OrderAddressKind;
use App\Settings\GeneralSettings;
use DateTimeZone;
use Illuminate\Support\Facades\DB;
use libphonenumber\NumberParseException;
use libphonenumber\PhoneNumberToTimeZonesMapper;
use libphonenumber\PhoneNumberUtil;

/**
 * The time zone quiet hours and the daily cap are counted in (BLD-39): the delivery country of the order, then the country
 * of the member's default address, then `general.timezone`. A country with several zones needs an entry in
 * `messaging.country_timezones`; without one it counts as unknown. When the caller knows no such place, an SMS or WhatsApp
 * recipient's zone is read from the phone number (BLD-36).
 */
final readonly class RecipientTimezone
{
    private const string UNKNOWN = 'Etc/Unknown';

    public function __construct(private GeneralSettings $general) {}

    public function forOrder(int $orderId, ?int $userId = null): string
    {
        $delivery = DB::table('order_addresses')->where('order_id', $orderId)->where('kind', OrderAddressKind::Shipping->value)->value('country_code');

        return $this->ofCountry(is_string($delivery) ? $delivery : null) ?? $this->forUser($userId);
    }

    public function forUser(?int $userId): string
    {
        $profile = $userId === null ? null : DB::table('customer_addresses')->where('user_id', $userId)->orderByRaw('CASE WHEN default_shipping_key IS NULL THEN 1 ELSE 0 END')->orderByDesc('id')->value('country_code');

        return $this->ofCountry(is_string($profile) ? $profile : null) ?? $this->general->timezone;
    }

    /**
     * The zone of the country and area of an international number; a number that cannot be read, or that has no known
     * zone, gets the fallback.
     */
    public function forPhone(string $phone, string $fallback): string
    {
        if (! str_starts_with($phone, '+')) {
            return $fallback;
        }

        try {
            $number = PhoneNumberUtil::getInstance()->parse($phone);
        } catch (NumberParseException) {
            return $fallback;
        }

        $zone = PhoneNumberToTimeZonesMapper::getInstance()->getTimeZonesForNumber($number)[0] ?? self::UNKNOWN;

        return $zone === self::UNKNOWN ? $fallback : $zone;
    }

    private function ofCountry(?string $country): ?string
    {
        if ($country === null || $country === '') {
            return null;
        }

        $configured = config()->array('messaging.country_timezones')[$country] ?? null;

        if (is_string($configured)) {
            return $configured;
        }

        $zones = DateTimeZone::listIdentifiers(DateTimeZone::PER_COUNTRY, $country);

        return count($zones) === 1 ? $zones[0] : null;
    }
}
