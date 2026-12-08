<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Services\Identity\PanelSignOut;
use Filament\Auth\Http\Responses\Contracts\LogoutResponse;
use Filament\Facades\Filament;

/**
 * Stands in for Filament's sign-out in both panels: that one empties the whole session and so signed the other panel out too.
 */
final readonly class PanelLogoutController
{
    public function __construct(private PanelSignOut $signOut) {}

    public function __invoke(): LogoutResponse
    {
        $this->signOut->handle(Filament::getAuthGuard());

        return app(LogoutResponse::class);
    }
}
