<?php

declare(strict_types=1);

namespace App\Services\Social;

use App\Contracts\StaffInbox;
use App\Data\Notifications\StaffNotice;
use App\Data\Notifications\StaffNoticeLevel;
use App\Enums\StaffRole;
use App\Models\User;
use Throwable;

/**
 * Tells the administrators once when the Instagram token has expired, so the empty feed is not noticed by chance (edge case
 * "token expired" of content-media.md).
 */
final readonly class InstagramAlerts
{
    public function __construct(private StaffInbox $inbox) {}

    public function expired(): void
    {
        $text = (string) __('instagram_alerts.token_expired', [], config()->string('app.locale'));

        foreach (User::query()->whereHas('roles', static fn ($roles) => $roles->whereIn('name', [StaffRole::Admin->value, StaffRole::SuperAdmin->value]))->get() as $admin) {
            try {
                $this->inbox->deliver($admin, new StaffNotice($text, StaffNoticeLevel::Warning));
            } catch (Throwable $exception) {
                report($exception);
            }
        }
    }
}
