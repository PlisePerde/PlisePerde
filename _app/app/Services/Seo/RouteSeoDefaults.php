<?php

declare(strict_types=1);

namespace App\Services\Seo;

use App\Settings\GeneralSettings;
use App\ValueObjects\SeoTarget;
use InvalidArgumentException;

/**
 * The title and description a fixed page has before anyone writes its SEO fields. The storefront and the SEO panel preview both
 * read them here, so the preview shows what the page really says.
 */
final readonly class RouteSeoDefaults
{
    public function __construct(private GeneralSettings $general) {}

    /**
     * @return array{title: string, description: string|null, page_type: string}
     */
    public function for(string $routeKey, string $locale): array
    {
        return match ($routeKey) {
            SeoTarget::ROUTE_HOME => ['title' => $this->general->brand_name, 'description' => $this->general->brand_slogan[$locale] ?? null, 'page_type' => 'home'],
            SeoTarget::ROUTE_BLOG_INDEX => ['title' => (string) __('store.blog.title', [], $locale), 'description' => (string) __('store.blog.intro', [], $locale), 'page_type' => 'blog'],
            SeoTarget::STORE_PAGE_PREFIX.'contact' => ['title' => (string) __('contact_page.title', [], $locale), 'description' => (string) __('contact_page.intro', [], $locale), 'page_type' => 'content'],
            SeoTarget::STORE_PAGE_PREFIX.'site-map' => ['title' => (string) __('layout.sitemap.title', [], $locale), 'description' => (string) __('layout.sitemap.intro', [], $locale), 'page_type' => 'content'],
            SeoTarget::STORE_PAGE_PREFIX.'samples' => ['title' => (string) __('samples.title', [], $locale), 'description' => (string) __('samples.intro', [], $locale), 'page_type' => 'content'],
            SeoTarget::STORE_PAGE_PREFIX.'finder' => ['title' => (string) __('finder.title', [], $locale), 'description' => (string) __('finder.intro', [], $locale), 'page_type' => 'content'],
            SeoTarget::STORE_PAGE_PREFIX.'appointment.request' => ['title' => (string) __('store.appointment.title', [], $locale), 'description' => null, 'page_type' => 'appointment'],
            default => throw new InvalidArgumentException("The fixed page {$routeKey} has no SEO defaults."),
        };
    }
}
