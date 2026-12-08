<?php

declare(strict_types=1);

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Staff\StaffPasswordLinks;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class CreateUser extends CreateRecord
{
    #[\Override]
    protected static string $resource = UserResource::class;

    /**
     * The account opens with a password nobody knows; its owner replaces it from the mailed link.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    #[\Override]
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return [...$data, 'password' => Str::password(48)];
    }

    protected function afterCreate(): void
    {
        $member = $this->getRecord();
        $actor = Auth::user();

        if (! $member instanceof User || ! $actor instanceof User) {
            return;
        }

        // Who opened the account and with which roles stays on record: the roles are written by the relationship field, which fires no role event (TD-196).
        app(AuditLogger::class)->record('security', 'staff_account_created', 'Staff account created', ['roles' => array_values(array_map(strval(...), $member->unsetRelation('roles')->getRoleNames()->sort()->all()))], $member, $actor);

        // The mail is a side effect of a stored account: it goes out only once the create transaction has committed.
        DB::afterCommit(static function () use ($member, $actor): void {
            if (! app(StaffPasswordLinks::class)->invite($member, $actor)) {
                Notification::make()->warning()->title(__('staff_access.created_without_link'))->persistent()->send();
            }
        });
    }

    #[\Override]
    protected function getCreatedNotificationTitle(): string
    {
        return (string) __('staff_access.created_with_link');
    }
}
