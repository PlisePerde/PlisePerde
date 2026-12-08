<?php

declare(strict_types=1);

namespace App\Livewire\Store;

use App\Models\User;
use App\Services\Notifications\MemberInbox;
use App\Settings\AppearanceSettings;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * The header's bell for a signed-in visitor: the unread count on the icon and the latest notifications under it. The list is
 * read only once the panel opens; the count refreshes while the bell is on screen.
 */
final class NotificationBell extends Component
{
    /** Filament's notification window listens for this and reads the list again. */
    private const string PANEL_REFRESH = 'databaseNotificationsSent';

    /** Which header carries this bell; the two are on the page together, so their panels need different ids. */
    #[Locked]
    public string $placement = 'header';

    #[Locked]
    public bool $loaded = false;

    public function load(): void
    {
        $this->loaded = true;
    }

    public function open(string $id): void
    {
        $member = $this->member();

        if (! $member instanceof User) {
            return;
        }

        $url = app(MemberInbox::class)->open($member, $id);
        $this->dispatch(self::PANEL_REFRESH);

        if ($url !== null) {
            $this->redirect($url);
        }
    }

    public function markAllRead(): void
    {
        $member = $this->member();

        if ($member instanceof User) {
            app(MemberInbox::class)->markAllRead($member);
            $this->dispatch(self::PANEL_REFRESH);
        }
    }

    public function clear(): void
    {
        $member = $this->member();

        if ($member instanceof User) {
            app(MemberInbox::class)->clear($member);
            $this->dispatch(self::PANEL_REFRESH);
        }
    }

    public function render(): View
    {
        $member = $this->member();
        $inbox = app(MemberInbox::class);
        $unread = $member instanceof User ? $inbox->unreadCount($member) : 0;
        $cap = config()->integer('store.notifications.badge_cap');

        return view('livewire.store.notification-bell', [
            'signedIn' => $member instanceof User,
            'unread' => $unread,
            'badgeEnabled' => app(AppearanceSettings::class)->app_badge_enabled,
            'badge' => $unread === 0 ? null : ($unread > $cap ? $cap.'+' : (string) $unread),
            'entries' => $member instanceof User && $this->loaded ? $inbox->latest($member, config()->integer('store.notifications.limit')) : [],
            'name' => $this->placement === 'header' ? 'notifications' : 'notifications-'.$this->placement,
            'poll' => config()->integer('store.notifications.poll_seconds'),
        ]);
    }

    private function member(): ?User
    {
        $user = Auth::user();

        return $user instanceof User ? $user : null;
    }
}
