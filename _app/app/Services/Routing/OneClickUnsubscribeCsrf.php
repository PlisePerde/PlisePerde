<?php

declare(strict_types=1);

namespace App\Services\Routing;

use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;

/**
 * A mail client that honours `List-Unsubscribe-Post` posts to the unsubscribe address with no session and no CSRF token (RFC 8058,
 * N-1). Those addresses alone skip the forgery check; the signed link in the address is the proof and the controller still verifies it.
 */
final class OneClickUnsubscribeCsrf
{
    private const string PAGE = 'unsubscribe';

    public static function register(): void
    {
        foreach (array_keys(config()->array('token_pages.'.self::PAGE.'.slugs')) as $locale) {
            PreventRequestForgery::except(trim(TokenPageUrl::path(self::PAGE, (string) $locale), '/'));
        }
    }
}
