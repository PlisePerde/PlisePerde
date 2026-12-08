<?php

declare(strict_types=1);

namespace App\Services\Routing;

use App\Services\Localization\TurkishText;
use App\Settings\GeneralSettings;

/**
 * The host names the application answers to (TD-055): the hosts of APP_URL and of the `general.site_url` setting, each with and
 * without "www.", the loopback names, and the names listed in TRUSTED_HOSTS. They are handed to the framework as exact-match patterns; a request with
 * any other Host header is refused before anything is cached or linked from it.
 */
final class TrustedHosts
{
    /**
     * @return list<string> regular expressions as the framework's host check expects them
     */
    public static function patterns(): array
    {
        $hosts = [
            self::hostOf(config()->string('app.url')),
            self::hostOf((string) rescue(static fn (): string => app(GeneralSettings::class)->site_url, '', false)),
            ...array_map(trim(...), explode(',', config()->string('security.trusted_hosts'))),
        ];

        // The loopback names stay answerable for the server's own health probes; a page cached for them is keyed by that host.
        $patterns = ['^localhost$', '^127\.0\.0\.1$'];

        foreach (array_unique(array_filter($hosts)) as $host) {
            $bare = str_starts_with($host, 'www.') ? substr($host, 4) : $host;
            $patterns[] = '^(www\.)?'.preg_quote($bare, '/').'$';
        }

        return array_values(array_unique($patterns));
    }

    private static function hostOf(string $url): string
    {
        $host = parse_url($url, PHP_URL_HOST);

        return is_string($host) ? app(TurkishText::class)->lower($host, 'en') : '';
    }
}
