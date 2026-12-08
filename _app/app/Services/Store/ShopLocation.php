<?php

declare(strict_types=1);

namespace App\Services\Store;

use App\Settings\ContactSettings;

/**
 * Where the shop is and when it is open, for the contact and showroom pages (HZM-32..HZM-34): every value is a contact setting.
 */
final readonly class ShopLocation
{
    public function __construct(private ContactSettings $contact, private OpeningHoursText $openingHours) {}

    public function address(): string
    {
        return implode(', ', array_filter(array_map(trim(...), [$this->contact->address_street, $this->contact->address_neighbourhood, $this->contact->address_postal_code.' '.$this->contact->address_district, $this->contact->address_city])));
    }

    /**
     * @return array<string, string> day key => opening hours in the page language, empty while the shop is closed that day
     */
    public function weeklyHours(string $locale): array
    {
        $hours = [];

        foreach (array_keys(OpeningHoursText::DAYS) as $day) {
            $hours[$day] = $this->openingHours->ofDay($day, $locale);
        }

        return $hours;
    }

    /** The embed address of the map; the page only requests it after the visitor asks (no third-party request before a click). */
    public function mapEmbedUrl(): string
    {
        // A place id pins the shop's own listing; without one the map is centred on the coordinates.
        $placeId = trim((string) $this->contact->google_place_id);

        return $placeId !== ''
            ? strtr(config()->string('appointments.map_embed_place_url'), ['{place}' => rawurlencode($placeId)])
            : strtr(config()->string('appointments.map_embed_url'), ['{lat}' => rawurlencode($this->contact->latitude), '{lng}' => rawurlencode($this->contact->longitude)]);
    }

    public function holidayNotice(string $locale): ?string
    {
        $notice = trim((string) ($this->contact->holiday_notice[$locale] ?? ''));

        return $notice === '' ? null : $notice;
    }

    /** The directions link is the map address; the share link stands in while it is empty (HZM-32). */
    public function mapShareUrl(): string
    {
        return $this->contact->maps_url !== '' ? $this->contact->maps_url : $this->contact->maps_share_url;
    }

    /**
     * @return list<array{date: string, hours: string}> the dated exceptions still ahead, as the page writes them
     */
    public function specialDays(string $locale): array
    {
        return $this->openingHours->specialDays($locale);
    }
}
