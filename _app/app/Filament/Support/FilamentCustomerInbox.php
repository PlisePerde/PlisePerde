<?php

declare(strict_types=1);

namespace App\Filament\Support;

use App\Contracts\CustomerInbox;
use App\Data\Notifications\CustomerNotice;
use App\Models\User;
use App\Services\Notifications\NotificationAudience;
use Filament\Actions\Action;
use Filament\Notifications\Notification;

/**
 * Stores a member message as a customer panel database notification. The title is plain text; Filament renders it as HTML, so it
 * is escaped here.
 */
final class FilamentCustomerInbox implements CustomerInbox
{
    private const string OPEN_ACTION = 'open';

    public function deliver(User $member, CustomerNotice $notice): void
    {
        Notification::make()->title(e($notice->title))->info()
            ->actions([Action::make(self::OPEN_ACTION)->label($notice->actionLabel)->url($notice->url)->markAsRead()])
            ->viewData([NotificationAudience::KEY => NotificationAudience::MEMBER])
            ->sendToDatabase($member);
    }
}
