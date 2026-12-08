<?php

declare(strict_types=1);

namespace App\Services\Backup;

use App\Contracts\StaffInbox;
use App\Data\Notifications\StaffNotice;
use App\Data\Notifications\StaffNoticeLevel;
use App\Models\User;
use Throwable;

/**
 * Tells the member of staff who started a backup (or a Drive upload) from the panel how it ended (backups-restore.md section 5);
 * failures are mailed by the runner as well.
 */
final readonly class BackupRequestNotice
{
    public function __construct(private StaffInbox $inbox) {}

    public function succeeded(?int $userId, string $archive): void
    {
        $this->deliver($userId, new StaffNotice(trans()->string('admin_ops.backup.succeeded', ['archive' => $archive], config()->string('app.locale')), StaffNoticeLevel::Info));
    }

    public function failed(?int $userId): void
    {
        $this->deliver($userId, new StaffNotice(trans()->string('admin_ops.backup.failed', [], config()->string('app.locale')), StaffNoticeLevel::Danger));
    }

    private function deliver(?int $userId, StaffNotice $notice): void
    {
        $user = $userId === null ? null : User::query()->find($userId);

        if (! $user instanceof User) {
            return;
        }

        try {
            $this->inbox->deliver($user, $notice);
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
