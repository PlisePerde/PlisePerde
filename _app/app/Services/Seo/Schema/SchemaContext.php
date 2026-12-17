<?php

declare(strict_types=1);

namespace App\Services\Seo\Schema;

use App\Services\Localization\Locales;
use App\Settings\GeneralSettings;

/**
 * The identifiers every node of the page graph shares (structured-data.md §1) and the full language tag of a page (SD-07).
 */
final readonly class SchemaContext
{
    public function __construct(private GeneralSettings $general, private Locales $locales) {}

    public function site(): string
    {
        return rtrim($this->general->site_url, '/');
    }

    public function organizationId(): string
    {
        return $this->site().'/#organization';
    }

    public function storeId(): string
    {
        return $this->site().'/#store';
    }

    /**
     * The site in one language: each language has its own home address, so it is its own `WebSite` with its own identifier;
     * one identifier for every language would give one entity five addresses and five languages (structured-data.md §1).
     */
    public function websiteId(?string $locale = null): string
    {
        return $locale === null || $locale === $this->locales->default()->code ? $this->site().'/#website' : $this->site().'/'.$locale.'/#website';
    }

    public function languageTag(string $locale): string
    {
        $tag = $this->locales->active()->firstWhere('code', $locale)?->language_tag;

        return is_string($tag) && $tag !== '' ? $tag : $locale;
    }
}
