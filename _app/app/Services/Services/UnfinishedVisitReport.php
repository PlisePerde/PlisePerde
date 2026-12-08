<?php

declare(strict_types=1);

namespace App\Services\Services;

use App\Contracts\AdminLinks;
use App\Data\Notifications\StaffNotice;
use App\Data\Notifications\StaffNoticeLevel;
use App\Models\Appointment;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Notifications\StaffAlerts;

/**
 * The team's report that a visit could not be done (AK-06). The appointment keeps its status: what happens next is the
 * office's step. The alert carries a link and the reason, never the customer's data.
 */
final readonly class UnfinishedVisitReport
{
    public const array REASONS = ['customer_absent', 'part_missing_or_damaged', 'measure_mismatch', 'other'];

    public function __construct(private AuditLogger $audit, private StaffAlerts $alerts, private AdminLinks $links) {}

    public function send(Appointment $visit, string $reason, string $note, User $team): void
    {
        $this->audit->record('appointments', 'visit_not_completed', 'Team could not complete the visit', ['appointment' => $visit->public_id, 'reason' => $reason, 'note' => $note], $visit, $team);
        $locale = config()->string('app.locale');

        $this->alerts->toHolders('Update:Appointment', new StaffNotice((string) __('staff_alerts.visit_not_completed', ['reason' => __('order_ops.task.reasons.'.$reason, [], $locale)], $locale), StaffNoticeLevel::Warning,
            actionLabel: (string) __('staff_alerts.open', [], $locale), actionUrl: $this->links->appointment($visit->public_id)));
    }
}
