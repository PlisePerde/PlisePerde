<?php

declare(strict_types=1);

namespace App\Services\Routing;

use App\Services\Localization\TurkishText;

/**
 * Sets one campaign parameter of an address. Values are written as lower-case words joined by hyphens, so reports do not
 * split one campaign into several spellings.
 */
final class CampaignParameters
{
    public static function apply(string $address, string $name, string $value): string
    {
        [$withoutFragment, $fragment] = array_pad(explode('#', $address, 2), 2, null);
        [$path, $query] = array_pad(explode('?', (string) $withoutFragment, 2), 2, '');
        parse_str((string) $query, $parameters);
        $written = trim($value) === '' ? '' : app(TurkishText::class)->slug($value, 'tr');

        if ($written === '') {
            unset($parameters[$name]);
        } else {
            $parameters[$name] = $written;
        }

        $query = http_build_query($parameters, '', '&', PHP_QUERY_RFC3986);

        return $path.($query === '' ? '' : '?'.$query).($fragment === null ? '' : '#'.$fragment);
    }
}
