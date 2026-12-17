<?php

declare(strict_types=1);

namespace App\Services\Store;

use App\Enums\ServiceOfferingKey;
use App\Services\Content\ServiceOfferingPages;

/**
 * The fabric sample page (ADR-0831): the Free Fabric Samples service page, which carries the sample catalogue. Every "request a
 * sample" link reads its address here, so the page keeps one address however its slug is changed on the Our Services screen.
 */
final readonly class SamplePage
{
    public function __construct(private ServiceOfferingPages $offerings) {}

    /**
     * The address relative to the site root, or null while the page is not published and ready in the language.
     */
    public function path(?string $locale = null): ?string
    {
        return $this->offerings->linkOf(ServiceOfferingKey::Sample, $locale ?? app()->getLocale())['path'] ?? null;
    }

    public function url(?string $locale = null): ?string
    {
        return $this->offerings->linkOf(ServiceOfferingKey::Sample, $locale ?? app()->getLocale())['url'] ?? null;
    }
}
