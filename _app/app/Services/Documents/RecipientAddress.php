<?php

declare(strict_types=1);

namespace App\Services\Documents;

use App\Services\Identity\PhoneDisplay;
use App\Services\Orders\DeliveryAddress;
use Illuminate\Support\Facades\DB;
use Locale;

/**
 * The recipient block of an order's shipping address (name, printable lines, phone), shared by every document that may show
 * it, laid out the way the destination country writes an address (`countries.address_format_key`, DOK-40 catalogue row
 * "Kargo etiketi"). Callers ask for it only after the personal data permission was checked (DOK-23, DOK-24).
 */
final readonly class RecipientAddress
{
    private const string DEFAULT_FORMAT = 'generic';

    /**
     * @return array{name: string, lines: list<string>, phone: ?string}|null
     */
    public function for(int $orderId, ?string $locale = null): ?array
    {
        $address = app(DeliveryAddress::class)->of($orderId);

        if ($address === null) {
            return null;
        }

        $country = (string) $address->country_code;
        $format = (string) (DB::table('countries')->where('code', $country)->value('address_format_key') ?? self::DEFAULT_FORMAT);
        /** @var array<string, list<string>> $formats */
        $formats = config()->array('documents.address_formats');
        $values = [
            '{line1}' => (string) $address->address_line1,
            '{line2}' => (string) $address->address_line2,
            '{neighbourhood}' => (string) $address->neighbourhood_name,
            '{district}' => (string) $address->district_name,
            '{province}' => (string) $address->province_name,
            '{postal}' => (string) $address->postal_code,
            '{country}' => $country === '' ? '' : (string) Locale::getDisplayRegion('-'.$country, $locale ?? app()->getLocale()),
        ];
        $lines = [];

        foreach ($formats[$format] ?? $formats[self::DEFAULT_FORMAT] as $pattern) {
            $line = trim((string) preg_replace('/\s+/u', ' ', strtr($pattern, $values)), " \t/,");

            if ($line !== '') {
                $lines[] = $line;
            }
        }

        return [
            'name' => trim($address->first_name.' '.$address->last_name.' '.$address->company_name),
            'lines' => $lines,
            'phone' => $address->phone === null ? null : app(PhoneDisplay::class)->format((string) $address->phone),
        ];
    }
}
