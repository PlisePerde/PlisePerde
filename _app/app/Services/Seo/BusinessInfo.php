<?php

declare(strict_types=1);

namespace App\Services\Seo;

use App\Services\Store\OpeningHoursText;
use App\Settings\ContactSettings;
use App\Settings\GeneralSettings;

/**
 * Name, address, coordinates, phone, e-mail, opening hours, owner and developer of the business as text, from the one source every surface reads
 * (`general` and `contact` settings): llms.txt and every Markdown mirror print these lines (AI-25).
 */
final readonly class BusinessInfo
{
    public function __construct(private GeneralSettings $general, private ContactSettings $contact, private OpeningHoursText $hours) {}

    public function address(): string
    {
        return implode(' ', array_filter([
            $this->contact->address_neighbourhood,
            $this->contact->address_street,
            $this->contact->address_postal_code,
            $this->contact->address_district.'/'.$this->contact->address_city,
            $this->contact->address_country,
        ], static fn (string $part): bool => trim($part, ' /') !== ''));
    }

    /**
     * @return array<string, string> label => value; a value that is not set has no line
     */
    public function lines(string $locale): array
    {
        $coordinates = is_numeric($this->contact->latitude) && is_numeric($this->contact->longitude) ? $this->contact->latitude.', '.$this->contact->longitude : '';

        // Markdown readers may render raw HTML, so no markup from a stored value reaches the mirror or llms files.
        return array_filter(array_map(static fn (string $value): string => trim(strip_tags($value)), [
            (string) __('llms.fields.name', [], $locale) => $this->general->brand_name,
            (string) __('llms.fields.phone', [], $locale) => $this->contact->phone_e164,
            (string) __('llms.fields.email', [], $locale) => $this->contact->email,
            (string) __('llms.fields.address', [], $locale) => $this->address(),
            (string) __('llms.fields.coordinates', [], $locale) => $coordinates,
            (string) __('llms.fields.hours', [], $locale) => implode('; ', $this->hours->lines($locale)),
            (string) __('llms.fields.owner', [], $locale) => $this->company((string) $this->general->owner_name, (string) $this->general->owner_url),
            (string) __('llms.fields.developer', [], $locale) => $this->company($this->general->developer_name, $this->general->developer_url),
        ]), static fn (string $value): bool => $value !== '');
    }

    /**
     * The company that owns the shop or built the site, with its address, as the footer names it; empty while either is not set.
     */
    private function company(string $name, string $url): string
    {
        return trim($name) === '' || trim($url) === '' ? '' : trim($name).' ('.trim($url).')';
    }
}
