<?php

declare(strict_types=1);

namespace App\Services\Identity;

/**
 * "Chrome — macOS" from a browser's own description: an approximation for the person to recognise a device, never a check.
 */
final class UserAgentLabel
{
    /** @var array<string, string> pattern => browser name; the order matters, as most browsers also name Chrome or Safari */
    private const array BROWSERS = [
        '/Edg(e|A|iOS)?\//' => 'Edge', '/OPR\/|Opera/' => 'Opera', '/SamsungBrowser\//' => 'Samsung Internet',
        '/Firefox\/|FxiOS\//' => 'Firefox', '/Chrome\/|CriOS\//' => 'Chrome', '/Safari\//' => 'Safari',
    ];

    /** @var array<string, string> pattern => system name; phones come before the desktop names they also carry */
    private const array SYSTEMS = [
        '/iPhone/' => 'iPhone', '/iPad/' => 'iPad', '/Android/' => 'Android', '/Windows/' => 'Windows',
        '/Mac OS X|Macintosh/' => 'macOS', '/CrOS/' => 'ChromeOS', '/Linux/' => 'Linux',
    ];

    /**
     * @return string|null null when neither is recognised
     */
    public static function of(string $userAgent): ?string
    {
        $parts = array_filter([self::first(self::BROWSERS, $userAgent), self::first(self::SYSTEMS, $userAgent)]);

        return $parts === [] ? null : implode(' — ', $parts);
    }

    /**
     * @param  array<string, string>  $names
     */
    private static function first(array $names, string $userAgent): ?string
    {
        return array_find($names, static fn (string $name, string $pattern): bool => preg_match($pattern, $userAgent) === 1);
    }
}
