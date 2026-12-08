<?php

declare(strict_types=1);

namespace App\Services\Production;

use App\Data\Notifications\StaffNotice;
use App\Data\Notifications\StaffNoticeLevel;
use App\Exceptions\Production\ProductionJobException;
use App\Models\Order;
use App\Models\ProductionJob;
use App\Models\User;
use App\Services\Notifications\StaffAlerts;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * What follows a failed quality check (production.md §3 and edge cases): the job is planned again, and the production
 * staff are told when the same job failed twice or the promised date can no longer be kept. The customer is informed only
 * when staff record a new delivery date and choose to notify (PromisedDateRevision).
 */
final readonly class ReworkFollowUp
{
    private const int REPEATED_FAILURES = 2;

    public function __construct(private JobReplanner $replanner, private DeliveryRisk $risk, private StaffAlerts $alerts) {}

    public function after(int $jobId): void
    {
        $job = DB::table('production_jobs')->where('id', $jobId)->first(['public_id', 'order_id']);

        if ($job === null) {
            return;
        }

        try {
            $this->replanner->replan((string) $job->public_id, null, 'rework');
        } catch (ProductionJobException $exception) {
            // The rework itself stands; a day without capacity leaves the old plan for staff to fix.
            report($exception);
        }

        $order = Order::query()->findOrFail((int) $job->order_id);
        $failures = DB::table('production_job_events')->where('production_job_id', $jobId)->where('to_status', 'rework')->where('from_status', 'done')->count();
        $late = $this->risk->isLate($order);

        if ($failures < self::REPEATED_FAILURES && ! $late) {
            return;
        }

        $expected = $this->risk->expectedLatest($order);
        $this->alerts->send(new StaffNotice(
            (string) __($failures >= self::REPEATED_FAILURES ? 'admin_operations.rework.repeated' : 'admin_operations.rework.late', ['order' => $order->order_number, 'count' => $failures], config()->string('app.locale')),
            StaffNoticeLevel::Warning,
            $expected instanceof CarbonImmutable ? (string) __('admin_operations.rework.expected', ['date' => $expected->format(config()->string('regional.date_format'))], config()->string('app.locale')) : null,
        ), static fn (User $user): bool => $user->can('change_order_status') && $user->can('viewAny', ProductionJob::class));
    }
}
