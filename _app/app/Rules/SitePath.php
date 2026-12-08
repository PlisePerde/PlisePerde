<?php

declare(strict_types=1);

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * A site-relative canonical path (url-rules): starts with a single "/", has no "//" prefix, no "." or ".." segment, no query or
 * fragment, and a page path ends with "/". Only a file endpoint (a last segment with an extension, e.g. /sitemap.xml) is exempt
 * from the trailing slash.
 */
final class SitePath implements ValidationRule
{
    private const int DECODE_PASSES = 2;

    private const string CHARACTERS = '/^\/[A-Za-z0-9._~%\/-]*$/';

    public static function accepts(string $value): bool
    {
        if (preg_match(self::CHARACTERS, $value) !== 1 || str_starts_with($value, '//')) {
            return false;
        }

        $segments = explode('/', $value);

        if (str_contains($value, '//') || ! self::segmentsAreSafe($segments)) {
            return false;
        }

        return str_ends_with($value, '/') || str_contains(end($segments), '.');
    }

    /**
     * A dot segment hides behind percent encoding (/%2e%2e/, /%252e%252e/) and so do a slash, a backslash and a control character,
     * so every segment is judged after decoding, twice for a double-encoded value.
     *
     * @param  list<string>  $segments
     */
    private static function segmentsAreSafe(array $segments): bool
    {
        foreach ($segments as $segment) {
            $decoded = $segment;

            for ($pass = 0; $pass < self::DECODE_PASSES; $pass++) {
                $decoded = rawurldecode($decoded);

                if ($decoded === '.' || $decoded === '..' || preg_match('#[\x00-\x1F\x7F\\\\/]#', $decoded) === 1) {
                    return false;
                }
            }
        }

        return true;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! self::accepts($value)) {
            $fail('admin.redirects.path_invalid')->translate();
        }
    }
}
