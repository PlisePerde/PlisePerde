<?php

declare(strict_types=1);

namespace App\Services\Seo;

use App\Settings\IntegrationSettings;
use App\Settings\SeoSettings;

/**
 * The search engines' ownership tags of the storefront head (`seo.google_site_verification`, `seo.bing_site_verification`,
 * `seo.ahrefs_site_verification`) and the AdSense account tag, whose content is the publisher id of the integration settings;
 * an empty code prints nothing.
 */
final readonly class SiteVerification
{
    private const array NAMES = ['google-site-verification' => 'google_site_verification', 'msvalidate.01' => 'bing_site_verification', 'ahrefs-site-verification' => 'ahrefs_site_verification'];

    private const string ADSENSE_NAME = 'google-adsense-account';

    public function __construct(private SeoSettings $seo, private IntegrationSettings $integrations) {}

    /**
     * @return array<string, string> meta name => code
     */
    public function tags(): array
    {
        $tags = [];

        foreach (self::NAMES as $name => $property) {
            $code = trim((string) $this->seo->{$property});

            if ($code !== '') {
                $tags[$name] = $code;
            }
        }

        $publisher = trim((string) $this->integrations->adsense_publisher_id);

        if ($publisher !== '') {
            $tags[self::ADSENSE_NAME] = $publisher;
        }

        return $tags;
    }
}
