<?php

declare(strict_types=1);

namespace App\Services\Newsletter;

/**
 * The double opt-in confirmation address in the reader's language (config/newsletter.php `confirm_slugs`); the routes and the
 * messages read this one definition (URL-13).
 */
final class NewsletterConfirmUrl
{
    public static function path(string $locale, string $token): string
    {
        $slugs = config()->array('newsletter.confirm_slugs');
        $default = config()->string('store_pages.default_locale');
        $locale = array_key_exists($locale, $slugs) ? $locale : $default;

        return ($locale === $default ? '/' : '/'.$locale.'/').$slugs[$locale].'/'.$token.'/';
    }
}
