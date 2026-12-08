<?php

declare(strict_types=1);

namespace App\Services\Content;

/**
 * The only link shapes an editor may put on a storefront button: a path on this site or an https address. Anything else
 * (javascript:, data:, protocol-relative addresses) is refused.
 */
final class LinkTarget
{
    public const int MAX_LENGTH = 2048;

    /** Where a menu item or a social profile leads while its real address is not known yet (ADR-0745). */
    public const string PLACEHOLDER = '#';

    public static function isValid(string $target): bool
    {
        if ($target === '' || strlen($target) > self::MAX_LENGTH || preg_match('/[\x00-\x20\x7f]/', $target) === 1) {
            return false;
        }

        if (str_starts_with($target, '/')) {
            return ! str_starts_with($target, '//') && ! str_contains($target, '\\');
        }

        return str_starts_with($target, 'https://') && filter_var($target, FILTER_VALIDATE_URL) !== false;
    }

    public static function isExternal(string $target): bool
    {
        return ! str_starts_with($target, '/');
    }

    /**
     * A path on this site gets the trailing slash every page address ends with, before it is stored (ADR-0005, URL-04). A file
     * path (last part with a dot), the query and the fragment are kept as typed, and an external address is never touched.
     */
    public static function normalise(string $target): string
    {
        if (! str_starts_with($target, '/') || str_starts_with($target, '//')) {
            return $target;
        }

        $cut = strcspn($target, '?#');
        $path = substr($target, 0, $cut);
        $rest = substr($target, $cut);

        return str_ends_with($path, '/') || str_contains(basename($path), '.') ? $target : $path.'/'.$rest;
    }
}
