<?php

declare(strict_types=1);

namespace App\Services\Shipping;

/**
 * The carrier's tracking address for one parcel: the carrier's template with the tracking number put in (one rule for the staff
 * shipment list and the customer's order page).
 */
final class TrackingLink
{
    public const string PLACEHOLDER = '{tracking_number}';

    /**
     * Null when there is no number or the template cannot take one: a template without the placeholder would send every parcel to the same page.
     */
    public static function for(?string $template, ?string $number): ?string
    {
        if ($template === null || $number === null || $number === '' || ! str_contains($template, self::PLACEHOLDER)) {
            return null;
        }

        return str_replace(self::PLACEHOLDER, rawurlencode($number), $template);
    }
}
