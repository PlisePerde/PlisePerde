<?php

declare(strict_types=1);

namespace App\Services\Security;

use App\Settings\IntegrationSettings;

/**
 * The extra hosts the storefront policy must allow for the measurement tags that are switched on (G-001): Google when a tag
 * manager or measurement id is set, Google AdSense when a publisher id is set, Meta when a pixel id is set. Nothing is added while no tag is configured, so the policy
 * stays as strict as the site really needs. The host lists live in config/security.php.
 */
final readonly class AnalyticsCspSources
{
    /**
     * @return array<string, list<string>> directive name => hosts to append
     */
    public function forStorefront(): array
    {
        // The error pages are shown while the database may be down: without settings there are simply no extra hosts.
        $enabled = rescue(fn (): array => $this->enabledProviders(app(IntegrationSettings::class)), [], false);

        $sources = [];

        foreach ($enabled as $provider) {
            foreach (config()->array('security.csp_analytics.'.$provider) as $directive => $hosts) {
                $sources[(string) $directive] = array_values([...($sources[(string) $directive] ?? []), ...array_map(strval(...), (array) $hosts)]);
            }
        }

        return $sources;
    }

    /**
     * @return list<string>
     */
    private function enabledProviders(IntegrationSettings $integrations): array
    {
        $enabled = [];

        if ($this->filled($integrations->gtm_container_id) || $this->filled($integrations->ga4_measurement_id)) {
            $enabled[] = 'google';
        }

        if ($this->filled($integrations->ahrefs_analytics_key)) {
            $enabled[] = 'ahrefs';
        }

        if ($this->filled($integrations->adsense_publisher_id)) {
            $enabled[] = 'adsense';
        }

        if ($this->filled($integrations->meta_pixel_id)) {
            $enabled[] = 'meta';
        }

        return $enabled;
    }

    private function filled(?string $value): bool
    {
        return $value !== null && $value !== '';
    }
}
