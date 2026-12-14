<?php

declare(strict_types=1);

namespace App\Services\Seo;

use App\Settings\SeoSettings;

/**
 * The search engines' ownership tags of the storefront head (`seo.google_site_verification`, `seo.bing_site_verification`,
 * `seo.ahrefs_site_verification`);
 * an empty code prints nothing.
 */
final readonly class SiteVerification
{
    private const array NAMES = ['google-site-verification' => 'google_site_verification', 'msvalidate.01' => 'bing_site_verification', 'ahrefs-site-verification' => 'ahrefs_site_verification'];

    public function __construct(private SeoSettings $seo) {}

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

        return $tags;
    }
}
