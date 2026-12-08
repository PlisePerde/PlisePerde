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

    public function websiteId(): string
    {
        return $this->site().'/#website';
    }

    public function languageTag(string $locale): string
    {
        $tag = $this->locales->active()->firstWhere('code', $locale)?->language_tag;

        return is_string($tag) && $tag !== '' ? $tag : $locale;
    }
}
