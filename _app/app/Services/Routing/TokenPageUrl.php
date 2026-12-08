<?php

declare(strict_types=1);

namespace App\Services\Routing;

/**
 * Addresses of the mailed token pages in the reader's language (config/token_pages.php), so a link in a German mail
 * opens the German page and not the Turkish one (AGENTS rule 4 and 5).
 */
final class TokenPageUrl
{
    /**
     * Path with leading and trailing slash, for example "/en/recover-cart/{token}/".
     */
    public static function path(string $key, string $locale, ?string $token = null): string
    {
        $slugs = config()->array('token_pages.'.$key.'.slugs');
        $default = config()->string('store_pages.default_locale');
        $locale = array_key_exists($locale, $slugs) ? $locale : $default;
        $prefix = $locale === $default ? '/' : '/'.$locale.'/';

        return $prefix.$slugs[$locale].'/'.($token === null ? '' : $token.'/');
    }

    public static function url(string $key, string $locale, ?string $token = null): string
    {
        return SiteUrl::to(self::path($key, $locale, $token));
    }
}
