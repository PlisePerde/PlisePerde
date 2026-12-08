<?php

declare(strict_types=1);

namespace App\Services\Store\Corporate;

/**
 * Share addresses of a page for the networks named in config/corporate.php. They are plain links, so no network script runs on the page.
 */
final readonly class ShareUrls
{
    /** The name of a network as people write it: a brand name from the configuration, or the translated word for email. */
    public function networkName(string $network): string
    {
        $name = config()->string('corporate.network_names.'.$network, '');

        return $name !== '' ? $name : __('corporate.networks.'.$network);
    }

    /**
     * @param  list<string>  $networks
     * @return array<string, array{href: string, icon: string|null}> network key => address and icon
     */
    public function for(string $url, string $title, array $networks): array
    {
        $links = [];

        foreach ($networks as $network) {
            $definition = config()->array('corporate.share_links.'.$network, []);

            if ($definition === []) {
                continue;
            }

            $links[$network] = [
                'href' => strtr((string) $definition['url'], ['{url}' => rawurlencode($url), '{title}' => rawurlencode($title)]),
                'icon' => $definition['icon'],
            ];
        }

        return $links;
    }
}
