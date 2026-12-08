<?php

declare(strict_types=1);

namespace App\Services\Routing;

use App\Settings\GeneralSettings;
use Illuminate\Http\Request;

/**
 * The scheme and host of `general.site_url`, when a request came for the same site under another form: plain http, or with a
 * "www." that the setting does not have (or the other way round). Any other host (a local or test copy) is left alone, and a
 * request a proxy reports as https is never redirected for its scheme, so a TLS-terminating proxy cannot cause a loop.
 */
final readonly class CanonicalOrigin
{
    private const string WWW = 'www.';

    /**
     * @return string|null "https://example.com" to redirect to, null when the request already has the canonical origin
     */
    public function redirectFor(Request $request): ?string
    {
        if (! config()->boolean('urls.canonical_origin_redirect')) {
            return null;
        }

        $site = rescue(static fn (): array|false => parse_url(app(GeneralSettings::class)->site_url), false, false);

        if (! is_array($site) || ! isset($site['scheme'], $site['host'])) {
            return null;
        }

        $host = TrailingSlashPolicy::lowercase($site['host']);
        $requested = TrailingSlashPolicy::lowercase($request->getHost());

        if ($this->withoutWww($requested) !== $this->withoutWww($host)) {
            return null;
        }

        $wrongHost = $requested !== $host;
        $wrongScheme = $site['scheme'] === 'https' && ! $request->isSecure() && ! str_contains((string) $request->headers->get('X-Forwarded-Proto'), 'https');

        return $wrongHost || $wrongScheme ? $site['scheme'].'://'.$host.(isset($site['port']) ? ':'.$site['port'] : '') : null;
    }

    private function withoutWww(string $host): string
    {
        return str_starts_with($host, self::WWW) ? substr($host, strlen(self::WWW)) : $host;
    }
}
