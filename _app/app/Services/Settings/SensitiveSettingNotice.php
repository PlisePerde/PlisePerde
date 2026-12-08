<?php

declare(strict_types=1);

namespace App\Services\Settings;

use App\Contracts\StaffInbox;
use App\Data\Notifications\StaffNotice;
use App\Data\Notifications\StaffNoticeLevel;
use App\Enums\StaffRole;
use App\Models\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Throwable;

/**
 * Tells the other super administrators that money or safety settings changed (CS-02, CU-03). Never carries a secret.
 */
final readonly class SensitiveSettingNotice
{
    public function __construct(private StaffInbox $inbox) {}

    /**
     * @param  list<string>  $lines
     */
    public function send(string $group, array $lines, ?Authenticatable $actor): void
    {
        if ($lines === []) {
            return;
        }

        $notice = new StaffNotice(
            (string) __('settings_flow.sensitive_changed', ['page' => __('admin.settings.pages.'.$group), 'name' => $actor instanceof User ? $actor->name : '—']),
            StaffNoticeLevel::Warning,
            implode(' ', $lines),
        );

        foreach (User::query()->role(StaffRole::SuperAdmin->value)->whereKeyNot($actor?->getAuthIdentifier() ?? 0)->get() as $recipient) {
            try {
                $this->inbox->deliver($recipient, $notice);
            } catch (Throwable $exception) {
                // The change is stored; a notice that cannot be delivered is reported, never undone.
                report($exception);
            }
        }
    }
}
