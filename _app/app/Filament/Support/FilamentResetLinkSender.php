<?php

declare(strict_types=1);

namespace App\Filament\Support;

use App\Contracts\ResetLinkSender;
use App\Enums\StaffRole;
use App\Filament\PanelIds;
use App\Models\User;
use App\Services\Routing\CustomerPanelPaths;
use Filament\Auth\Notifications\ResetPassword;
use Filament\Facades\Filament;
use Illuminate\Auth\Events\PasswordResetLinkSent;
use Illuminate\Support\Facades\Password;
use RuntimeException;
use SensitiveParameter;

/**
 * The signed, single-use reset link of the panel the account belongs to (staff: the admin panel; everyone else: the member panel,
 * MUS-65, MUS-91), through that panel's password broker.
 */
final class FilamentResetLinkSender implements ResetLinkSender
{
    public function send(User $user): bool
    {
        $paths = app(CustomerPanelPaths::class);
        $panelId = $user->hasAnyRole(StaffRole::names()) ? PanelIds::ADMIN : $paths->panelId($paths->memberLocale($user->preferred_locale));
        $panel = Filament::getPanel($panelId) ?? throw new RuntimeException('The panel is not registered: '.$panelId);

        $status = Password::broker($panel->getAuthPasswordBroker())->sendResetLink(['email' => $user->email], static function (User $member, #[SensitiveParameter] string $token) use ($panel): void {
            if (! $member->canAccessPanel($panel)) {
                return;
            }

            $notification = app(ResetPassword::class, ['token' => $token]);
            $notification->url = $panel->getResetPasswordUrl($token, $member);
            $member->notify($notification);
            event(new PasswordResetLinkSent($member));
        });

        return $status === Password::RESET_LINK_SENT;
    }
}
