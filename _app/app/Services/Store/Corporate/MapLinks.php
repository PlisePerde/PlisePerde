<?php

declare(strict_types=1);

namespace App\Services\Store\Corporate;

/**
 * "Open in maps" addresses for a place given by its coordinates: one link per provider, built from the templates in config/corporate.php.
 * Nothing is loaded from a provider; the visitor leaves the page only by following a link.
 */
final readonly class MapLinks
{
    /**
     * @return array<string, string> provider key => address
     */
    public function for(string $latitude, string $longitude, string $name): array
    {
        $links = [];

        foreach (config()->array('corporate.map_links') as $provider => $template) {
            $links[(string) $provider] = strtr((string) $template, [
                '{latitude}' => rawurlencode($latitude),
                '{longitude}' => rawurlencode($longitude),
                '{name}' => rawurlencode($name),
            ]);
        }

        return $links;
    }
}
