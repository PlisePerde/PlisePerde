<?php

declare(strict_types=1);

namespace App\Filament\Support;

use App\Services\Routing\CustomerPanelPaths;
use Filament\Notifications\Notification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * The customer's password reset page answers an expired or altered link with the request page and a notice, not a bare "forbidden".
 */
final readonly class ExpiredResetLink
{
    /** Flashed address the request page fills its field with. */
    public const string EMAIL = 'password_reset_email';

    public function __construct(private CustomerPanelPaths $paths) {}

    public function redirect(Request $request): ?RedirectResponse
    {
        if (! $request->routeIs(...array_map(static fn (string $pattern): string => $pattern.'auth.password-reset.reset', CustomerPanelPaths::routePatterns()))) {
            return null;
        }

        Notification::make()->danger()->title(__('customer_identity.reset_link_expired'))->persistent()->send();

        $email = $request->query('email');

        if (is_string($email) && filter_var($email, FILTER_VALIDATE_EMAIL) !== false) {
            $request->session()->flash(self::EMAIL, $email);
        }

        return redirect()->to($this->paths->passwordRequest());
    }
}
