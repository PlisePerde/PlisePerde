<?php

declare(strict_types=1);

namespace App\Services\Routing;

/**
 * The shape limits of a chosen slug (URL-34): at most `urls.slug_max_length` characters, and never only digits or something that
 * reads like a ULID, which would look like an identifier address.
 */
final class SlugFormat
{
    private const string ULID_PATTERN = '/^[0-9a-hjkmnp-tv-z]{26}$/';

    public static function maxLength(): int
    {
        return config()->integer('urls.slug_max_length');
    }

    public static function isAllowed(string $slug): bool
    {
        return $slug !== ''
            && strlen($slug) <= self::maxLength()
            && preg_match('/^[0-9-]+$/', $slug) !== 1
            && preg_match(self::ULID_PATTERN, $slug) !== 1;
    }
}
