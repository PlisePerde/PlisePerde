<?php

declare(strict_types=1);

namespace App\Services\Production;

use App\Enums\ProductionJobStatus;
use App\Exceptions\Production\ProductionJobException;
use App\Exceptions\Production\SchedulingException;
use App\Models\Order;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Puts one job on the calendar again on staff's request (URT-26, URT-27): from today, by first available day, without
 * counting its present place. Nothing else moves, and the customer's promised date is never changed here (URT-29).
 */
final readonly class JobReplanner
{
    private const array PLANNABLE = ['queued', 'scheduled', 'rework'];

    public function __construct(private ProductionScheduler $scheduler) {}

    /**
     * @throws ProductionJobException when the job's state does not allow planning or no day has capacity
     */
    public function replan(string $publicId, ?int $actorId, string $reason): CarbonImmutable
    {
        return DB::transaction(function () use ($publicId, $actorId, $reason): CarbonImmutable {
            $job = DB::table('production_jobs')->where('public_id', $publicId)->lockForUpdate()->firstOrFail();

            if (! in_array($job->status, self::PLANNABLE, true)) {
                throw ProductionJobException::notAllowed((string) $job->status, ProductionJobStatus::Scheduled->value);
            }

            $order = Order::query()->findOrFail((int) $job->order_id);

            try {
                $plan = $this->scheduler->plan((int) $job->capacity_units, now(), areaMm2: (int) $job->capacity_area_mm2, exceptJobId: (int) $job->id);
            } catch (SchedulingException) {
                throw ProductionJobException::noCapacity((int) $job->id);
            }

            $status = $job->status === ProductionJobStatus::Queued->value ? ProductionJobStatus::Scheduled->value : (string) $job->status;
            DB::table('production_jobs')->where('id', $job->id)->update(['scheduled_date' => $plan->end->toDateString(), 'status' => $status, 'needs_replanning' => false, 'version' => (int) $job->version + 1, 'updated_at' => now()]);
            DB::table('production_job_events')->insert(['production_job_id' => $job->id, 'from_status' => $job->status, 'to_status' => $status, 'operation_key' => 'job:'.$job->id.':replanned:'.((int) $job->version), 'actor_user_id' => $actorId, 'note' => mb_substr($reason.' (order '.$order->order_number.')', 0, 500), 'occurred_at' => now()]);

            return $plan->end;
        });
    }

    /**
     * Staff give a job priority with a reason (URT-26): it moves to the top of the workshop list and is planned from today.
     */
    public function prioritize(string $publicId, ?int $actorId, string $reason): void
    {
        if (trim($reason) === '') {
            throw ProductionJobException::reasonRequired();
        }

        DB::transaction(function () use ($publicId, $actorId, $reason): void {
            DB::table('production_jobs')->where('public_id', $publicId)->update(['is_priority' => true, 'updated_at' => now()]);

            try {
                $this->replan($publicId, $actorId, 'priority: '.$reason);
            } catch (ProductionJobException $exception) {
                // Without a free day the priority still stands; the job keeps its place until capacity exists.
                if ($exception->reason !== 'no_capacity') {
                    throw $exception;
                }

                $job = DB::table('production_jobs')->where('public_id', $publicId)->first(['id', 'status', 'version']);
                DB::table('production_job_events')->insert(['production_job_id' => $job?->id, 'from_status' => $job?->status, 'to_status' => $job?->status, 'operation_key' => 'job:'.$job?->id.':priority:'.$job?->version, 'actor_user_id' => $actorId, 'note' => mb_substr('priority: '.$reason, 0, 500), 'occurred_at' => now()]);
            }
        });
    }
}
