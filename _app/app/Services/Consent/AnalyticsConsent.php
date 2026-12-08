<?php

declare(strict_types=1);

namespace App\Services\Consent;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Whether the visitor's latest stored cookie choice allows analytics. The browser already sends nothing without consent; this
 * is the server's own check, read from the stored record and never from the cookie's content (KVG-13).
 */
final readonly class AnalyticsConsent
{
    public function __construct(private ConsentCookie $cookie) {}

    public function granted(Request $request): bool
    {
        $id = $this->cookie->id($request);

        if ($id === null) {
            return false;
        }

        return (bool) DB::table('cookie_consents')->where('consent_id', $id)->orderByDesc('id')->value('analytics');
    }
}
