<?php

declare(strict_types=1);

namespace App\Filament\Resources\PrivacyRequests;

use App\Exceptions\LastSuperAdminException;
use App\Exceptions\Privacy\AccountDeletionException;
use App\Jobs\ExportPersonalData;
use App\Models\PrivacyRequest;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Privacy\AccountAnonymizer;
use App\Services\Privacy\PrivacySubject;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Auth;

/**
 * The two pieces of work a request asks for, done from the request itself, so its outcome can be checked: preparing the
 * data export of the account and erasing (anonymizing) it.
 */
final class PrivacySubjectActions
{
    private const array EXPORT_KINDS = ['export', 'portability'];

    public static function prepareExport(): Action
    {
        return Action::make('prepareExport')
            ->label(__('privacy_admin.prepare_export'))
            ->color('gray')
            ->requiresConfirmation()
            ->modalDescription(__('privacy_admin.prepare_export_help'))
            ->visible(static fn (PrivacyRequest $record): bool => in_array($record->kind, self::EXPORT_KINDS, true) && self::account($record) instanceof User && (bool) Auth::user()?->can('view_personal_data'))
            ->action(static function (PrivacyRequest $record): void {
                $actor = PrivacyRequestResource::actor();
                $account = self::account($record);
                abort_unless($account instanceof User && $actor->can('view_personal_data'), 403);

                ExportPersonalData::dispatch((int) $account->getKey(), $record->id);
                app(AuditLogger::class)->record('privacy', 'request_export_requested', 'Data export prepared for a privacy request', ['request' => $record->public_id], $record, $actor);
                Notification::make()->success()->title(__('privacy_admin.export_queued'))->send();
            });
    }

    public static function eraseAccount(): Action
    {
        return Action::make('eraseAccount')
            ->label(__('privacy_admin.erase_account'))
            ->color('danger')
            ->requiresConfirmation()
            ->modalDescription(__('privacy_admin.erase_account_help'))
            // Only a request the owner proved: the member's own, or one whose mailed link was confirmed (an address merely typed proves nothing).
            ->visible(static fn (PrivacyRequest $record): bool => $record->kind === 'erasure' && self::isProven($record) && self::account($record) instanceof User && (bool) Auth::user()?->can(PrivacyRequestResource::PERMISSION) && (bool) Auth::user()->can('view_personal_data'))
            ->action(static function (PrivacyRequest $record): void {
                $actor = PrivacyRequestResource::actor();
                $account = self::account($record);
                abort_unless(self::isProven($record) && $account instanceof User && $actor->can('view_personal_data'), 403);

                try {
                    app(AccountAnonymizer::class)->anonymize($account);
                } catch (AccountDeletionException|LastSuperAdminException $exception) {
                    Notification::make()->danger()->title($exception instanceof AccountDeletionException ? (string) __('privacy_admin.erase_blocked.'.$exception->reason) : $exception->getMessage())->send();

                    return;
                }

                app(AuditLogger::class)->record('privacy', 'request_account_erased', 'Account erased from a privacy request', ['request' => $record->public_id], $record, $actor);
                PrivacyRequestResource::report(true, 'erased_done');
            });
    }

    private static function isProven(PrivacyRequest $record): bool
    {
        return $record->user_id !== null || $record->verified_at !== null;
    }

    /**
     * The account still waiting for the work: none once it is closed, not in progress or already anonymized.
     */
    private static function account(PrivacyRequest $record): ?User
    {
        if ($record->status !== 'in_progress') {
            return null;
        }

        $account = app(PrivacySubject::class)->account($record);

        return $account instanceof User && $account->status !== User::STATUS_ANONYMIZED ? $account : null;
    }
}
