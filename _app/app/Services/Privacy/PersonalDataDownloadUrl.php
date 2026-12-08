<?php

declare(strict_types=1);

namespace App\Services\Privacy;

use App\Services\Routing\SiteUrl;

/**
 * Address of one export file in the member's language (config/privacy.php `download_slugs`): one fixed segment and one token that
 * carries the file stamp and the format (docs/01-rules/url-rules.md URL-70).
 */
final class PersonalDataDownloadUrl
{
    /** The file stamp the export writer produces, then the format. */
    public const string TOKEN_PATTERN = '\d{14}-[a-z0-9]{6}-(json|pdf)';

    /** Path with leading and trailing slash, for example "/en/download-personal-data/{token}/". */
    public static function path(string $locale, string $token): string
    {
        $slugs = config()->array('privacy.download_slugs');
        $default = config()->string('store_pages.default_locale');
        $locale = array_key_exists($locale, $slugs) ? $locale : $default;

        return ($locale === $default ? '/' : '/'.$locale.'/').$slugs[$locale].'/'.$token.'/';
    }

    public static function url(string $locale, string $name, string $format): string
    {
        return SiteUrl::onRequest(self::path($locale, $name.'-'.$format));
    }
}
