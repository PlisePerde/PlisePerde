<?php

declare(strict_types=1);

namespace App\Filament\Resources\Users\Actions;

use App\Enums\StaffRole;
use App\Enums\UserStatus;
use App\Exceptions\LastSuperAdminException;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Identity\SessionRevoker;
use App\Services\Staff\StaffAccountStatus;
use App\Services\Staff\StaffPasswordLinks;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;

/**
 * "Suspend" and "reactivate" of a staff account, shared by the user list and the edit page. There is no delete action (SCR-12);
 * the permission is checked again inside each action because a hidden button is not authorization.
 */
final class StaffAccountActions
{
    public static function suspend(): Action
    {
        return Action::make('suspend')
            ->label(__('admin_users.suspend'))
            ->icon(Heroicon::OutlinedNoSymbol)
            ->color('danger')
            ->requiresConfirmation()
            ->modalDescription(__('admin_users.suspend_confirm'))
            ->visible(static fn (User $record): bool => $record->status === UserStatus::Active->value && self::maySuspend($record))
            ->action(static function (User $record, Action $action): void {
                $actor = self::authorizedActor($record);

                try {
                    app(StaffAccountStatus::class)->suspend($record, $actor);
                } catch (LastSuperAdminException $exception) {
                    Notification::make()->danger()->title($exception->getMessage())->send();
                    $action->halt();
                }

                Notification::make()->success()->title(__('admin_users.suspended'))->send();
            });
    }

    public static function reactivate(): Action
    {
        return Action::make('reactivate')
            ->label(__('admin_users.reactivate'))
            ->icon(Heroicon::OutlinedArrowPath)
            ->requiresConfirmation()
            ->visible(static fn (User $record): bool => $record->status === UserStatus::Suspended->value && self::maySuspend($record))
            ->action(static function (User $record): void {
                app(StaffAccountStatus::class)->reactivate($record, self::authorizedActor($record));
                Notification::make()->success()->title(__('admin_users.reactivated'))->send();
            });
    }

    /**
     * A colleague who lost the second factor enrols a new device at the next sign-in; only the super admin may do this (ARC panel MFA).
     */
    public static function resetMfa(): Action
    {
        return Action::make('resetMfa')
            ->label(__('admin_users.reset_mfa'))
            ->icon(Heroicon::OutlinedKey)
            ->color('gray')
            ->requiresConfirmation()
            ->modalDescription(__('admin_users.reset_mfa_confirm'))
            ->visible(static fn (User $record): bool => self::mayResetMfa($record))
            ->action(static function (User $record): void {
                $actor = Auth::user();
                abort_unless($actor instanceof User && self::mayResetMfa($record), 403);

                app(StaffAccountStatus::class)->resetMfa($record, $actor);
                Notification::make()->success()->title(__('admin_users.mfa_reset'))->send();
            });
    }

    /**
     * Mails the account its single-use password link, for a new colleague or one who cannot get in (ADR 0320). The staff member
     * who sends it never sees the link or the password.
     */
    public static function sendPasswordLink(): Action
    {
        return Action::make('sendPasswordLink')
            ->label(__('staff_access.send_link'))
            ->icon(Heroicon::OutlinedEnvelope)
            ->color('gray')
            ->requiresConfirmation()
            ->modalDescription(__('staff_access.send_link_confirm'))
            ->visible(static fn (User $record): bool => $record->status === UserStatus::Active->value && self::maySendLink($record))
            ->action(static function (User $record): void {
                $actor = Auth::user();
                abort_unless($actor instanceof User && self::maySendLink($record), 403);

                $sent = app(StaffPasswordLinks::class)->invite($record, $actor);
                $notification = Notification::make()->title(__($sent ? 'staff_access.link_sent' : 'staff_access.link_not_sent'));
                ($sent ? $notification->success() : $notification->warning())->send();
            });
    }

    /**
     * Signs a colleague out everywhere; the account stays open and can sign in again (CZ-04, DI-04).
     */
    public static function closeSessions(): Action
    {
        return Action::make('closeSessions')
            ->label(__('order_ops.sessions.close_all'))
            ->icon(Heroicon::OutlinedArrowRightStartOnRectangle)
            ->color('gray')
            ->requiresConfirmation()
            ->modalDescription(__('order_ops.sessions.close_all_help'))
            ->visible(static fn (User $record): bool => self::maySuspend($record))
            ->action(static function (User $record): void {
                $actor = self::authorizedActor($record);
                $closed = app(SessionRevoker::class)->revokeAll($record);
                app(AuditLogger::class)->record('security', 'staff_sessions_closed', 'Sessions of a staff account closed', ['sessions' => $closed], $record, $actor);
                Notification::make()->success()->title(__('order_ops.sessions.closed_count', ['count' => $closed]))->send();
            });
    }

    /** Whoever may change the account may send its link; the protected maintenance account only to its own owner. */
    private static function maySendLink(User $record): bool
    {
        $actor = Auth::user();

        return $actor instanceof User && $actor->can('update', $record) && (! $record->is_protected || $actor->is($record));
    }

    private static function mayResetMfa(User $record): bool
    {
        $actor = Auth::user();

        return $actor instanceof User && $actor->hasRole(StaffRole::SuperAdmin->value) && ! $actor->is($record);
    }

    private static function authorizedActor(User $record): User
    {
        $actor = Auth::user();
        abort_unless($actor instanceof User && self::maySuspend($record), 403);

        return $actor;
    }

    /**
     * The own session is excluded here too: the super admin passes every policy through the gate.
     */
    private static function maySuspend(User $record): bool
    {
        $actor = Auth::user();

        return $actor instanceof User && ! $actor->is($record) && $actor->can('suspend', $record);
    }
}
