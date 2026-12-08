<?php

declare(strict_types=1);

namespace App\Filament\Support;

use App\Contracts\StaffInbox;
use App\Data\Notifications\StaffNotice;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Notifications\Notification;

/**
 * Stores a staff message as a panel (database) notification. A notice is plain text that may quote what a customer or a provider
 * wrote, while Filament renders title and body as sanitised HTML (links and pictures survive), so both are escaped here.
 */
final class FilamentStaffInbox implements StaffInbox
{
    private const string OPEN_ACTION = 'open';

    public function deliver(User $recipient, StaffNotice $notice): void
    {
        $notification = Notification::make()->title(e($notice->title))->status($notice->level->value);

        if ($notice->body !== null) {
            $notification->body(e($notice->body));
        }

        if ($notice->actionLabel !== null && $notice->actionUrl !== null) {
            $notification->actions([Action::make(self::OPEN_ACTION)->label($notice->actionLabel)->url($notice->actionUrl)]);
        }

        $notification->sendToDatabase($recipient);
    }
}
