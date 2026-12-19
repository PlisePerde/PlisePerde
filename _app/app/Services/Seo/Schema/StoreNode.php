<?php

declare(strict_types=1);

namespace App\Services\Seo\Schema;

use App\Services\Localization\MoneyFormatter;
use App\Services\Pricing\PriceAtlas;
use App\Services\Pricing\PriceDisplay;
use App\Services\Reviews\StoreReviewService;
use App\Settings\ContactSettings;
use App\Settings\GeneralSettings;
use App\Settings\SeoSettings;
use Illuminate\Support\Carbon;

/**
 * The shop as a local business (SD-21…SD-24): address, position, opening hours, dated exceptions and map from the contact
 * settings, so the structured data, the footer, the contact page, the mirrors and llms.txt show the same facts. Its rating is
 * the approved store reviews the footer shows on every page (SD-16, ADR-0816); the Google profile score never enters it. Its price range is the one the price
 * list shows, the cheapest and the dearest square metre (SD-22).
 */
final readonly class StoreNode
{
    private const array DAYS = ['mon' => 'Monday', 'tue' => 'Tuesday', 'wed' => 'Wednesday', 'thu' => 'Thursday', 'fri' => 'Friday', 'sat' => 'Saturday', 'sun' => 'Sunday'];

    public function __construct(private SchemaContext $context, private GeneralSettings $general, private ContactSettings $contact, private SeoSettings $seo, private StoreReviewService $storeReviews, private BrandNames $names, private PriceAtlas $prices, private PriceDisplay $display, private MoneyFormatter $money) {}

    /**
     * @param  string|null  $image  the full address of a photo of the shop's work (the home page's share picture)
     * @return array<string, mixed>
     */
    public function toArray(string $url, string $locale, ?string $image = null): array
    {
        $contact = $this->contact;
        $shop = [
            '@type' => $this->seo->local_business_type !== '' ? $this->seo->local_business_type : config()->string('seo.local_business_type'),
            '@id' => $this->context->storeId(),
            'name' => $this->general->brand_name,
            'alternateName' => $this->names->alternates(),
            'url' => $url,
            'image' => $image,
            'telephone' => $contact->phone_e164,
            'email' => $contact->email,
            'priceRange' => $this->priceRange($locale),
            'address' => ['@type' => 'PostalAddress', 'streetAddress' => trim($contact->address_street.' '.$contact->address_neighbourhood), 'postalCode' => $contact->address_postal_code, 'addressLocality' => $contact->address_district, 'addressRegion' => $contact->address_city, 'addressCountry' => $contact->address_country],
            'hasMap' => $contact->maps_url,
            'sameAs' => $this->names->businessProfile(),
            'parentOrganization' => ['@id' => $this->context->organizationId()],
            'geo' => is_numeric($contact->latitude) && is_numeric($contact->longitude) ? ['@type' => 'GeoCoordinates', 'latitude' => (float) $contact->latitude, 'longitude' => (float) $contact->longitude] : null,
            'openingHoursSpecification' => $this->weekly(),
            'specialOpeningHoursSpecification' => $this->dated(),
            'aggregateRating' => $this->rating(),
        ];

        return array_filter($shop, static fn (mixed $value): bool => ! in_array($value, ['', null, []], true));
    }

    /**
     * The shown price of a square metre from the cheapest model to the dearest; nothing while no model can be priced.
     */
    private function priceRange(string $locale): ?string
    {
        $facts = $this->prices->facts($locale);

        if ($facts === null) {
            return null;
        }

        $zone = $this->display->zone();
        $ends = array_map(fn (int $minor): string => $this->money->format($this->display->money($minor, $zone), $locale), [$facts['squareMetreLowMinor'], $facts['squareMetreHighMinor']]);

        return implode(' - ', array_unique($ends));
    }

    /**
     * The approved store reviews written on this site as one rating, or nothing while there is none (SD-17).
     *
     * @return array<string, string>|null
     */
    private function rating(): ?array
    {
        $summary = $this->storeReviews->markupSummary();

        return $summary === null ? null : ['@type' => 'AggregateRating', 'ratingValue' => $summary['average'], 'reviewCount' => (string) $summary['count'], 'bestRating' => '5', 'worstRating' => '1'];
    }

    /**
     * @return list<array<string, string>>
     */
    private function weekly(): array
    {
        $hours = [];

        foreach (self::DAYS as $key => $day) {
            /** @var list<array{string, string}> $ranges */
            $ranges = $this->contact->opening_hours[$key] ?? [];

            foreach ($ranges as $range) {
                $hours[] = ['@type' => 'OpeningHoursSpecification', 'dayOfWeek' => 'https://schema.org/'.$day, 'opens' => $range[0], 'closes' => $range[1]];
            }
        }

        return $hours;
    }

    /**
     * Today's and later dated exceptions (SD-23); a closed day is written with the same opening and closing time 00:00.
     *
     * @return list<array<string, string>>
     */
    private function dated(): array
    {
        $today = Carbon::now($this->general->timezone)->toDateString();
        $special = [];

        foreach ($this->contact->special_hours as $date => $ranges) {
            if ((string) $date < $today || ! is_array($ranges)) {
                continue;
            }

            foreach ($ranges === [] ? [['00:00', '00:00']] : $ranges as $range) {
                if (is_array($range) && isset($range[0], $range[1])) {
                    $special[] = ['@type' => 'OpeningHoursSpecification', 'validFrom' => (string) $date, 'validThrough' => (string) $date, 'opens' => (string) $range[0], 'closes' => (string) $range[1]];
                }
            }
        }

        return $special;
    }
}
