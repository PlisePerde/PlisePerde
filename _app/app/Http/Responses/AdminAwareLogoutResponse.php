<?php

declare(strict_types=1);

namespace App\Http\Responses;

use App\Filament\PanelIds;
use Filament\Auth\Http\Responses\Contracts\LogoutResponse;
use Filament\Facades\Filament;
use Illuminate\Http\RedirectResponse;

/**
 * Signing out of the staff panel also asks the browser to drop what it stored for this origin: the cache and the storage
 * (`Clear-Site-Data`, OWASP session management; ADR 0320). The storefront shares the origin, so its device choices in that
 * browser (guest favourites, recently viewed, search history, listing view, app install notes and the service worker cache) go
 * too. Cookies are not cleared: the cookie consent stays. The member panel's sign-out is unchanged.
 */
final class AdminAwareLogoutResponse implements LogoutResponse
{
    public const string HEADER = 'Clear-Site-Data';

    public const string VALUE = '"cache", "storage"';

    public function toResponse($request): RedirectResponse
    {
        $response = redirect()->to(Filament::hasLogin() ? (string) Filament::getLoginUrl() : (string) Filament::getUrl());

        if (Filament::getCurrentPanel()?->getId() === PanelIds::ADMIN) {
            $response->headers->set(self::HEADER, self::VALUE);
        }

        return $response;
    }
}
