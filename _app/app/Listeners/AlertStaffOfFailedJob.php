<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Data\Notifications\StaffNotice;
use App\Data\Notifications\StaffNoticeLevel;
use App\Services\Notifications\StaffAlerts;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Tells the team that a background job was given up (BLD-53), at most once an hour for each kind of job so an outage
 * does not fill the notification centre. A failure here never hides the job's own failure.
 */
final readonly class AlertStaffOfFailedJob
{
    private const string PERMISSION = 'ViewAny:FailedJob';

    private const int QUIET_MINUTES = 60;

    public function __construct(private StaffAlerts $alerts) {}

    public function handle(JobFailed $event): void
    {
        try {
            $job = class_basename($event->job->resolveName());

            if (Cache::add('failed-job-alert:'.$job, true, now()->addMinutes(self::QUIET_MINUTES))) {
                $this->alerts->toHolders(self::PERMISSION, new StaffNotice((string) __('failed_jobs.alert', ['job' => $job], config()->string('app.locale')), StaffNoticeLevel::Danger));
            }
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
