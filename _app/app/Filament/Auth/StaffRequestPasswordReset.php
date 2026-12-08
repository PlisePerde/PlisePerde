<?php

declare(strict_types=1);

namespace App\Filament\Auth;

use App\Jobs\SendStaffPasswordResetLink;
use App\Services\Identity\IdentifierDigest;
use App\Services\Security\RateLimits;
use Filament\Auth\Pages\PasswordReset\RequestPasswordReset;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Filament\Support\Components\Attributes\Exposed;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;

/**
 * "I forgot my password" of the staff panel (ADR 0320). Every address gets the same answer and the same work: the account is
 * looked up and mailed by a queued job. The limits come from `security.rate_limits` and count the typed address and the network
 * address, never whether an account exists.
 */
final class StaffRequestPasswordReset extends RequestPasswordReset
{
    #[Exposed]
    public function request(): void
    {
        $email = (string) ($this->form->getState()['email'] ?? '');
        $wait = $this->waitSeconds($email);

        if ($wait !== null) {
            Notification::make()->danger()->title(__('staff_access.throttled', ['seconds' => $wait]))->send();

            return;
        }

        SendStaffPasswordResetLink::dispatch($email);

        $this->getSentNotification(Password::RESET_LINK_SENT)?->send();
        $this->form->fill();
    }

    #[\Override]
    public function content(Schema $schema): Schema
    {
        $content = parent::content($schema);

        return $content->components([...$content->getComponents(withHidden: true), $this->administratorHint()]);
    }

    private function administratorHint(): Text
    {
        return Text::make(__('staff_access.request_hint'));
    }

    /**
     * Counts the request, or says how long to wait while either counter is full.
     */
    private function waitSeconds(string $email): ?int
    {
        $limits = app(RateLimits::class);
        $counters = [
            'staff-password-reset:'.app(IdentifierDigest::class)->of($email).'|'.request()->ip() => $limits->values('password_reset'),
            'staff-password-reset-ip:'.request()->ip() => $limits->values('password_reset_ip'),
        ];

        foreach ($counters as $key => $limit) {
            if (RateLimiter::tooManyAttempts($key, $limit['max'])) {
                return max(1, RateLimiter::availableIn($key));
            }
        }

        foreach ($counters as $key => $limit) {
            RateLimiter::hit($key, $limit['decay_seconds']);
        }

        return null;
    }
}
