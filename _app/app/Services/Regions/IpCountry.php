<?php

declare(strict_types=1);

namespace App\Services\Regions;

use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\IpUtils;

/**
 * Country of the visitor's IP address read from the CDN's header (Q-30, recommended source: Cloudflare `CF-IPCountry`); no
 * GeoIP package or data set is involved. The header counts only from a trusted peer (S8-013). The address itself is never read, stored or logged (BLG-08).
 */
final readonly class IpCountry
{
    public function of(Request $request): ?string
    {
        if (! $this->comesFromTrustedPeer($request)) {
            return null;
        }

        $value = Str::upper(trim((string) $request->headers->get(config()->string('regions.ip_country_header'), '')));

        if (in_array($value, config()->array('regions.ip_country_unknown'), true)) {
            return null;
        }

        return preg_match('/^[A-Z]{2}$/', $value) === 1 ? $value : null;
    }

    /** A header is only a CDN statement when the connection itself comes from the CDN (or a local proxy in front of the app). */
    private function comesFromTrustedPeer(Request $request): bool
    {
        $peer = (string) $request->server->get('REMOTE_ADDR', '');

        return $peer !== '' && IpUtils::checkIp($peer, config()->array('regions.ip_country_trusted_ranges'));
    }
}
