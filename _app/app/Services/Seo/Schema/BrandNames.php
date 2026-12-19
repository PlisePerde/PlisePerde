<?php

declare(strict_types=1);

namespace App\Services\Seo\Schema;

use App\Settings\ContactSettings;
use App\Settings\GeneralSettings;

/**
 * The other names people and Google meet the shop under (ADR-0852): the brand written as one word and the bare domain, both worked out
 * from the brand name and the site address of the settings, so a brand in another sector or on another domain needs no code. They go
 * into `alternateName` of the site, the organisation and the shop beside the brand name (Google's site name guidance); the brand name
 * itself is never repeated.
 */
final readonly class BrandNames
{
    public function __construct(private GeneralSettings $general, private ContactSettings $contact) {}

    /**
     * @return list<string>
     */
    public function alternates(): array
    {
        $name = trim($this->general->brand_name);
        $host = (string) parse_url(trim($this->general->site_url), PHP_URL_HOST);
        $candidates = [str_replace(' ', '', $name), preg_replace('/^www\./', '', $host) ?? ''];
        $alternates = [];

        foreach ($candidates as $candidate) {
            $known = array_map(mb_strtolower(...), [$name, ...$alternates]);

            if ($candidate !== '' && ! in_array(mb_strtolower($candidate), $known, true)) {
                $alternates[] = $candidate;
            }
        }

        return $alternates;
    }

    /**
     * The shop's profile on Google Maps (the Google Business Profile the search box on the right of a brand search is drawn from), as
     * the one `sameAs` address that is the shop's own whatever the owner's accounts are.
     *
     * @return list<string>
     */
    public function businessProfile(): array
    {
        $url = trim($this->contact->maps_url);

        return str_starts_with($url, 'https://') ? [$url] : [];
    }
}
