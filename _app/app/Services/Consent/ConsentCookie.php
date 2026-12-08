<?php

declare(strict_types=1);

namespace App\Services\Consent;

use Illuminate\Http\Request;

/**
 * Reads the anonymous consent id from the visitor's own plain consent cookie (written by resources/js/cookie-consent.js). Only the id
 * is taken from it; the choice itself is always checked against the stored record (KVG-13).
 */
final class ConsentCookie
{
    /** The cookie name the browser script writes; it is also listed in config/cookies.php and exempt from encryption in bootstrap/app.php. */
    public const string NAME = 'cookie_consent';

    public function id(Request $request): ?string
    {
        $raw = $request->cookies->get(self::NAME);
        $choice = is_string($raw) ? json_decode($raw, true) : null;

        return is_array($choice) && is_string($choice['id'] ?? null) ? $choice['id'] : null;
    }
}
