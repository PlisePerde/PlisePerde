<?php

declare(strict_types=1);

namespace App\Services\Settings;

/**
 * Single place that maps a settings group to the caches it invalidates (AYR-12, SET-08).
 * Documented in docs/02-architecture/settings-system.md section 6.
 *
 * Cache identifiers: page, menu, manifest, sw, sitemap, robots, llms, md, jsonld, feed, mail, pdf, routes, price, listing, instagram.
 * `page`, `price`, `listing`, `menu` and `md` are version keys that cached copies embed. `feed` queues a rebuild of the feed files and
 * `instagram` drops the cached posts (RefreshDerivedContentOnSettingsSaved). `routes` rebuilds the route cache. The manifest,
 * the service worker, the sitemap, robots.txt, llms.txt, JSON-LD, e-mails and PDF documents are built from the settings on every
 * request, so their identifiers only record what a change reaches.
 */
final class SettingsImpactMap
{
    /**
     * @var array<string, list<string>>
     */
    private const array MAP = [
        'general' => ['page', 'manifest', 'sw', 'sitemap', 'robots', 'feed', 'mail', 'pdf', 'jsonld', 'llms', 'md'],
        'contact' => ['page', 'manifest', 'md', 'llms', 'jsonld', 'mail', 'pdf'],
        'regions' => ['page', 'price', 'feed'],
        'tax' => ['page', 'price', 'feed'],
        'payments' => ['page', 'mail', 'pdf'],
        'shipping' => ['page', 'price', 'feed', 'jsonld'],
        'seo' => ['page', 'sitemap', 'robots', 'jsonld', 'llms', 'md', 'feed'],
        'ai_bots' => ['robots', 'llms', 'md'],
        'integrations' => ['page', 'robots', 'llms', 'jsonld', 'feed', 'instagram'],

        'appearance' => ['page'],
        'security' => ['routes'],
        'maintenance' => ['page'],
        'legal' => ['page', 'pdf', 'jsonld'],
        'services' => ['page', 'price'],
        'pricing' => ['page', 'price', 'feed', 'jsonld', 'md'],
        'catalog' => ['page', 'price', 'listing', 'feed', 'jsonld', 'md'],
        'cart' => ['page'],
        'checkout' => ['page'],
        'orders' => ['page', 'pdf', 'mail'],
        'returns' => ['page', 'jsonld', 'md', 'pdf', 'feed'],
        'reviews' => ['page', 'jsonld'],
        'search' => ['page'],
        'inventory' => ['page', 'feed', 'jsonld'],
        'production' => ['page'],
        'documents' => ['pdf', 'mail'],
        'purchasing' => [],
        'messaging' => ['mail'],
        'automations' => [],
        'backup' => [],
        'retention' => [],
    ];

    /**
     * Whether the group is listed at all, with or without caches; every settings class must be (AYR-12).
     */
    public function knows(string $group): bool
    {
        return array_key_exists($group, self::MAP);
    }

    /**
     * @return list<string>
     */
    public function cachesFor(string $group): array
    {
        return self::MAP[$group] ?? [];
    }
}
