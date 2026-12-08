<?php

declare(strict_types=1);

namespace App\Services\Production;

use App\Services\Localization\ShopClock;
use Illuminate\Support\Facades\DB;

/**
 * What happened to a production job: its events with who and why, and the checks the last quality round did not pass.
 * Nothing about a customer or an amount is read (ROL-02).
 */
final readonly class JobRecord
{
    public function __construct(private ShopClock $clock) {}

    /**
     * @return list<array{at: string, status: string, actor: string, note: string}>
     */
    public function events(int $jobId): array
    {
        return array_values(DB::table('production_job_events as e')->leftJoin('users as u', 'u.id', '=', 'e.actor_user_id')->where('e.production_job_id', $jobId)->orderBy('e.id')
            ->get(['e.to_status', 'e.note', 'e.occurred_at', 'u.name'])
            ->map(fn (object $event): array => [
                'at' => $this->clock->panelDateTime($event->occurred_at.' UTC'),
                'status' => (string) $event->to_status,
                'actor' => (string) ($event->name ?? '—'),
                'note' => (string) ($event->note ?? '—'),
            ])->all());
    }

    /**
     * @return list<string> labels of the checks that failed in the latest quality round
     */
    public function failedChecks(int $jobId): array
    {
        $round = DB::table('production_quality_results')->where('production_job_id', $jobId)->max('job_version');

        return $round === null ? [] : array_values(DB::table('production_quality_results')->where('production_job_id', $jobId)->where('job_version', $round)->where('is_passed', false)->orderBy('id')->pluck('label_snapshot')->map(strval(...))->all());
    }
}
