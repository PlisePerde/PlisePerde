<?php

declare(strict_types=1);

namespace App\Services\Routing;

use Illuminate\Http\Request;

/**
 * Signed addresses that keep the trailing slash. Laravel's signed URLs are signed without it, so the browser's
 * canonical redirect (YON-06) would break them; here the signature covers the canonical path, the query and the expiry.
 */
final class SignedPath
{
    /**
     * @param  array<string, string>  $query  extra parameters that are part of the signature
     */
    public static function make(string $path, array $query = [], ?int $expires = null): string
    {
        $path = '/'.trim($path, '/').'/';

        if ($expires !== null) {
            $query['expires'] = (string) $expires;
        }

        $query['signature'] = self::signature($path, $query);

        // The signature covers path and query only, so the base is the shop's address whatever host built the link (URL-10).
        return SiteUrl::to($path.'?'.http_build_query($query));
    }

    public static function isValid(Request $request): bool
    {
        $given = (string) $request->query('signature');
        $query = array_map(strval(...), array_filter($request->query(), is_string(...)));
        unset($query['signature']);

        if (isset($query['expires']) && (int) $query['expires'] <= now()->getTimestamp()) {
            return false;
        }

        return $given !== '' && hash_equals(self::signature('/'.trim($request->path(), '/').'/', $query), $given);
    }

    /**
     * @param  array<string, string>  $query
     */
    private static function signature(string $path, array $query): string
    {
        ksort($query);

        return hash_hmac('sha256', $path.'?'.http_build_query($query), config()->string('app.key'));
    }
}
