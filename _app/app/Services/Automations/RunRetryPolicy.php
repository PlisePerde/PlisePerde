<?php

declare(strict_types=1);

namespace App\Services\Automations;

use App\Settings\AutomationSettings;
use Carbon\CarbonImmutable;
use stdClass;

/**
 * When an `automation_runs` row may be taken up again (OTM-16): a failed run waits `automations.retry_backoff_minutes` (growing waits, a
 * limited number of tries, never after a permanent failure); a run left "scheduled" by a process that died is taken up after
 * `automations.stuck_after_minutes`. A finished run (sent, skipped, cancelled) stays finished.
 */
final readonly class RunRetryPolicy
{
    public const string PERMANENT = 'permanent';

    public function __construct(private AutomationSettings $settings) {}

    public function canRetry(stdClass $run, CarbonImmutable $now): bool
    {
        if ($run->status === 'scheduled') {
            return CarbonImmutable::parse((string) $run->scheduled_at, 'UTC')->addMinutes(config()->integer('automations.stuck_after_minutes'))->lessThanOrEqualTo($now);
        }

        if ($run->status !== 'failed' || $run->skip_reason === self::PERMANENT) {
            return false;
        }

        $waits = array_values(array_map(intval(...), $this->settings->retry_backoff_minutes));
        $attempts = (int) $run->attempt_count;

        if ($attempts < 1 || $attempts > count($waits)) {
            return false;
        }

        return CarbonImmutable::parse((string) $run->executed_at, 'UTC')->addMinutes($waits[$attempts - 1])->lessThanOrEqualTo($now);
    }

    /**
     * Whether the run will never be taken up again: it is done, or it failed for good, or it used every try.
     */
    public function isFinished(stdClass $run): bool
    {
        if ($run->status === 'scheduled') {
            return false;
        }

        if ($run->status !== 'failed' || $run->skip_reason === self::PERMANENT) {
            return true;
        }

        $attempts = (int) $run->attempt_count;

        return $attempts < 1 || $attempts > count($this->settings->retry_backoff_minutes);
    }
}
