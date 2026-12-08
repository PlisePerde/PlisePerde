<?php

declare(strict_types=1);

namespace App\Services\Messaging;

use App\Contracts\StaffInbox;
use App\Data\Notifications\StaffNotice;
use App\Data\Notifications\StaffNoticeLevel;
use App\Enums\StaffRole;
use App\Models\User;
use Throwable;

/**
 * Tells the staff who manage templates that a message was stopped because its template is broken (OTM-08).
 */
final class StaffTemplateAlert
{
    public function notify(string $templateKey): void
    {
        try {
            $staff = User::query()->whereHas('roles', static fn ($roles) => $roles->whereIn('name', StaffRole::names()))->get();
        } catch (Throwable $exception) {
            report($exception);

            return;
        }

        foreach ($staff as $user) {
            try {
                if ($user->can('Update:NotificationTemplate')) {
                    app(StaffInbox::class)->deliver($user, new StaffNotice((string) __('admin.notifications.blocked', ['template' => $templateKey]), StaffNoticeLevel::Danger));
                }
            } catch (Throwable $exception) {
                report($exception);
            }
        }
    }
}
