<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Filament\Customer\Pages\Account;
use App\Mail\WelcomeMail;
use App\Models\User;
use App\Services\Messaging\MessageKey;
use App\Services\Routing\CustomerPanelPaths;
use App\Services\Routing\SiteUrl;
use App\Settings\SecuritySettings;
use Filament\Auth\Events\Registered as PanelRegistered;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Events\Verified;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * The welcome message goes out once, when a member's e-mail address is first verified (T-2.12.04). The send is claimed with an atomic
 * update on `users.welcome_sent_at` (released when the send fails), so a re-verification after an e-mail change or two parallel events send nothing twice (ADR 0028).
 */
final class SendWelcomeMail implements ShouldQueue
{
    public string $queue = 'notifications';

    public int $tries = 3;

    public int $timeout = 45;

    /**
     * @return list<int>
     */
    public function backoff(): array
    {
        return [10, 60, 300];
    }

    public function handle(Verified $event): void
    {
        $this->welcome($event->user);
    }

    /**
     * S-VC-2: while the shop does not ask for e-mail verification nobody ever verifies, so the welcome goes out at registration instead.
     * Binding guest orders and consents stays on `Verified` only: that needs proof that the address belongs to the member.
     */
    public function handleRegistered(Registered|PanelRegistered $event): void
    {
        if (app(SecuritySettings::class)->email_verification_required) {
            return;
        }

        $this->welcome($event instanceof PanelRegistered ? $event->getUser() : $event->user);
    }

    private function welcome(mixed $user): void
    {
        if (! $user instanceof User) {
            return;
        }

        $claimed = User::query()->whereKey($user->getKey())->whereNull('welcome_sent_at')->update(['welcome_sent_at' => now()]);

        if ($claimed === 0) {
            return;
        }

        try {
            $paths = app(CustomerPanelPaths::class);
            $welcome = new WelcomeMail($user->preferred_locale ?? app()->getLocale(), (string) ($user->first_name ?? $user->name), SiteUrl::fromAppUrl(Account::getUrl(panel: $paths->panelId($paths->memberLocale($user->preferred_locale)))));
            Mail::to($user->email)->send(MessageKey::tag($welcome, MessageKey::of('welcome', 'user', (string) $user->getKey(), '1', 'mail')));
        } catch (Throwable $exception) {
            // Without releasing the claim the retry would find it taken and the member would never get the welcome.
            User::query()->whereKey($user->getKey())->update(['welcome_sent_at' => null]);

            throw $exception;
        }
    }
}
