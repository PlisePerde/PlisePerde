<?php

declare(strict_types=1);

namespace App\Services\Notifications;

use App\Data\Notifications\InboxEntry;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Str;

/**
 * The signed-in person's notification list as the header bell reads it. It is the same set the customer panel's notification window
 * shows (Filament's format, member audience), and every read or write stays inside the owner's own rows.
 */
final readonly class MemberInbox
{
    public function unreadCount(User $member): int
    {
        return $this->query($member)->whereNull('read_at')->count();
    }

    /**
     * @return list<InboxEntry>
     */
    public function latest(User $member, int $limit): array
    {
        return array_values($this->query($member)->latest()->limit($limit)->get()->map($this->entry(...))->all());
    }

    /**
     * Marks one notification as read and returns the address it leads to; nothing happens for an id that is not the member's.
     */
    public function open(User $member, string $id): ?string
    {
        if (! Str::isUuid($id)) {
            return null;
        }

        $notification = $this->query($member)->whereKey($id)->first();

        if (! $notification instanceof DatabaseNotification) {
            return null;
        }

        $notification->markAsRead();

        return $this->entry($notification)->url;
    }

    public function markAllRead(User $member): void
    {
        $this->query($member)->whereNull('read_at')->update(['read_at' => now()]);
    }

    public function clear(User $member): void
    {
        $this->query($member)->delete();
    }

    /**
     * @return MorphMany<DatabaseNotification, User>
     */
    private function query(User $member): MorphMany
    {
        $query = $member->notifications()->whereIn('data->format', ['filament']);
        NotificationAudience::restrictToMember($query);

        return $query;
    }

    private function entry(DatabaseNotification $notification): InboxEntry
    {
        $data = (array) $notification->getAttribute('data');
        $url = $data['actions'][0]['url'] ?? null;

        return new InboxEntry(
            (string) $notification->getKey(),
            $this->plain($data['title'] ?? null) ?? '',
            $this->plain($data['body'] ?? null),
            $notification->unread(),
            $notification->created_at,
            is_string($url) && $url !== '' ? Str::sanitizeUrl($url) : null,
        );
    }

    /**
     * Titles are stored ready for Filament, which prints them as HTML; the bell prints plain text.
     */
    private function plain(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $text = trim(html_entity_decode(strip_tags($value), ENT_QUOTES | ENT_HTML5, 'UTF-8'));

        return $text === '' ? null : $text;
    }
}
