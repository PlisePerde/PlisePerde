<?php

declare(strict_types=1);

namespace App\Services\Outbox;

use App\Data\Notifications\StaffNotice;
use App\Data\Notifications\StaffNoticeLevel;
use App\Services\Notifications\StaffAlerts;

/**
 * Tells the team once that an outbox message will not be tried again (queues-scheduler §4). The row stays with its last
 * error; `ops:health` (M6) keeps counting it.
 */
final readonly class DeadOutboxAlert
{
    private const string PERMISSION = 'ViewAny:MessageLog';

    public function __construct(private StaffAlerts $alerts) {}

    public function raise(int $outboxId, string $topic): void
    {
        $this->alerts->toHolders(self::PERMISSION, new StaffNotice((string) __('staff_alerts.outbox_dead', ['id' => $outboxId, 'topic' => $topic], config()->string('app.locale')), StaffNoticeLevel::Danger));
    }
}
