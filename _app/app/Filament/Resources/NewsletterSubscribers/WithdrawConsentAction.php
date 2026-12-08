<?php

declare(strict_types=1);

namespace App\Filament\Resources\NewsletterSubscribers;

use App\Models\NewsletterSubscriber;
use App\Models\User;
use App\Services\Messaging\StaffConsentWithdrawal;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Auth;

/**
 * Takes a permission back for someone who asked by phone or mail. Only in this direction: the panel never gives a permission
 * from this list (docs/06-panels/blueprints/admin-subscribers.md, X-03).
 */
final class WithdrawConsentAction
{
    public static function make(): Action
    {
        $may = static fn (NewsletterSubscriber $record): bool => $record->getAttribute('action') === 'granted' && (bool) Auth::user()?->can('manage_consent');

        return Action::make('withdrawConsent')->label(__('order_ops.consent.withdraw'))->color('danger')->requiresConfirmation()
            ->modalDescription((string) __('order_ops.consent.withdraw_help'))
            ->visible($may)
            ->schema([Textarea::make('reason')->label(__('order_ops.consent.reason'))->required()->maxLength(500)])
            ->action(static function (NewsletterSubscriber $record, array $data) use ($may): void {
                $actor = Auth::user();
                abort_unless($actor instanceof User && $may($record), 403);
                $done = app(StaffConsentWithdrawal::class)->withdraw((int) $record->getKey(), (string) $data['reason'], $actor);
                $notification = Notification::make()->title(__($done ? 'order_ops.consent.withdrawn' : 'order_ops.consent.already'));
                ($done ? $notification->success() : $notification->warning())->send();
            });
    }
}
