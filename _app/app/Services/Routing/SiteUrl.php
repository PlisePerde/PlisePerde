<?php

declare(strict_types=1);

namespace App\Services\Routing;

use App\Services\Localization\TurkishText;
use App\Settings\GeneralSettings;

/**
 * Absolute addresses for links that leave the site, such as those in messages (URL-10): the base is the application address (`APP_URL`, TD-003), never the
 * host of whatever request or queue worker happens to build them. Every link of one message goes through here, so a message never
 * mixes two hosts (TD-010, ADR-0710); the launch check rejects a live site whose `APP_URL` names another host. Also the one rule for
 * what that setting may hold (URL-36).
 */
final class SiteUrl
{
    private const array DEVELOPMENT_HOSTS = ['localhost', '127.0.0.1'];

    /**
     * @param  string  $path  site-relative path starting with "/"
     */
    public static function to(string $path): string
    {
        return rtrim(config()->string('app.url'), '/').$path;
    }

    /**
     * An address the framework built on the current host (a Filament page URL) moved onto the site address (`general.site_url`), so a message holding it
     * keeps one host for all its links (TD-010).
     */
    public static function fromAppUrl(string $url): string
    {
        $parts = parse_url($url);

        return self::to(($parts['path'] ?? '/').(isset($parts['query']) ? '?'.$parts['query'] : ''));
    }

    /**
     * The address on the host of the current request, for links the visitor follows from the page that built them and for
     * the signed order and review links (their signature covers the path only).
     *
     * @param  string  $path  site-relative path starting with "/"
     */
    public static function onRequest(string $path): string
    {
        return rtrim(url('/'), '/').$path;
    }

    /**
     * A link to this site's own canonical address as a path on the host the visitor is on (TD-003): a copy of the shop served from
     * another host (a demo on localhost) is never left by following a link an editor or a service wrote with the full address.
     * Links to other sites, relative links and non-web schemes are returned unchanged.
     */
    public static function relative(string $url): string
    {
        $parts = parse_url($url);
        $site = parse_url((string) rescue(static fn (): string => app(GeneralSettings::class)->site_url, '', false));

        if (! is_array($parts) || ! is_array($site) || ! isset($parts['scheme'], $parts['host'], $site['host']) || ! in_array(app(TurkishText::class)->lower($parts['scheme'], 'en'), ['http', 'https'], true)) {
            return $url;
        }

        if (self::bareHost($parts['host']) !== self::bareHost($site['host']) || ($parts['port'] ?? null) !== ($site['port'] ?? null)) {
            return $url;
        }

        return ($parts['path'] ?? '/').(isset($parts['query']) ? '?'.$parts['query'] : '').(isset($parts['fragment']) ? '#'.$parts['fragment'] : '');
    }

    /**
     * A file of this site as a path, so a page opened by another name or an address of the network (a phone on the same
     * Wi-Fi) finds its icons and files there. An address of another host (an external disk) stays as it is.
     */
    public static function ownPath(string $url): string
    {
        $base = rtrim(config()->string('app.url'), '/');

        return str_starts_with($url, $base.'/') ? substr($url, strlen($base)) : $url;
    }

    private static function bareHost(string $host): string
    {
        $host = app(TurkishText::class)->lower($host, 'en');

        return str_starts_with($host, 'www.') ? substr($host, 4) : $host;
    }

    /**
     * https only (URL-09, URL-36); plain http is accepted for a development host.
     */
    public static function isAcceptable(string $url): bool
    {
        if (filter_var($url, FILTER_VALIDATE_URL) === false) {
            return false;
        }

        $scheme = parse_url($url, PHP_URL_SCHEME);

        return $scheme === 'https' || ($scheme === 'http' && in_array(parse_url($url, PHP_URL_HOST), self::DEVELOPMENT_HOSTS, true));
    }
}
