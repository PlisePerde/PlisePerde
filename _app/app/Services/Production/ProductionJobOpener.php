<?php

declare(strict_types=1);

namespace App\Services\Production;

use App\Enums\ProductionJobStatus;
use App\Enums\ProductType;
use App\Exceptions\Production\SchedulingException;
use App\Models\Order;
use App\Services\Services\MeasurementGate;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Opens the production jobs of a placed order and closes them when the order is cancelled. It has no dependency on the order transition service, which calls it
 * inside the placing transaction (URT-14).
 */
final readonly class ProductionJobOpener
{
    public function __construct(private RequestedDelivery $requestedDelivery, private CutSheetBuilder $sheets, private MeasurementGate $measurements) {}

    /**
     * Opens one job per made-to-measure line; standard, service and sample lines need none (URT-14, URT-15). Idempotent.
     * Called inside the transaction that places the order.
     */
    public function openFor(Order $order): int
    {
        $opened = 0;

        foreach (DB::table('order_items')->where('order_id', $order->id)->whereIn('item_kind', array_column(array_filter(ProductType::cases(), static fn (ProductType $type): bool => $type->requiresProduction()), 'value'))->orderBy('id')->get() as $item) {
            if (DB::table('production_jobs')->where('order_item_id', $item->id)->exists()) {
                continue;
            }

            $snapshot = $item->production_snapshot === null ? [] : (array) json_decode((string) $item->production_snapshot, true, 512, JSON_THROW_ON_ERROR);
            $jobId = DB::table('production_jobs')->insertGetId([
                'public_id' => Str::upper((string) Str::ulid()),
                'order_id' => $order->id,
                'order_item_id' => $item->id,
                'bill_of_materials_id' => $item->bill_of_materials_id,
                'status' => ProductionJobStatus::Queued->value,
                'capacity_units' => (int) $item->quantity,
                'capacity_area_mm2' => (int) $item->billable_area_mm2 * (int) $item->quantity,
                'cut_sheet_snapshot' => json_encode(['v' => 2, 'width_mm' => $item->width_mm, 'height_mm' => $item->height_mm, 'quantity' => (int) $item->quantity] + $this->sheets->build((int) $item->width_mm, $snapshot['outputs'] ?? [], $snapshot['materials'] ?? []), JSON_THROW_ON_ERROR),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $this->event($jobId, null, ProductionJobStatus::Queued->value, 'job:'.$jobId.':created', null, null);

            if ($this->measurements->waiting($order->id)) {
                $this->event($jobId, ProductionJobStatus::Queued->value, ProductionJobStatus::Queued->value, 'job:'.$jobId.':waiting_measurement', null, 'waiting_measurement');
            } else {
                $this->schedule($jobId, (int) $item->quantity, (int) $item->billable_area_mm2 * (int) $item->quantity, $order, (int) $item->id);
            }

            $opened++;
        }

        return $opened;
    }

    /**
     * Closes the workshop jobs of a cancelled order that are not finished yet (SPR-21). A finished job stays as it is: the goods exist.
     * Called inside the transaction that cancels the order. Idempotent.
     */
    public function cancelOpenFor(int $orderId, ?int $actorId, string $reasonCode): int
    {
        $closed = 0;
        $finished = [ProductionJobStatus::Done->value, ProductionJobStatus::QcPassed->value, ProductionJobStatus::Cancelled->value];

        foreach (DB::table('production_jobs')->where('order_id', $orderId)->whereNotIn('status', $finished)->orderBy('id')->lockForUpdate()->get() as $job) {
            $now = now();
            DB::table('production_jobs')->where('id', $job->id)->update(['status' => ProductionJobStatus::Cancelled->value, 'cancelled_at' => $now, 'version' => (int) $job->version + 1, 'updated_at' => $now]);
            $this->event((int) $job->id, (string) $job->status, ProductionJobStatus::Cancelled->value, 'job:'.$job->id.':order_cancelled', $actorId, 'order_cancelled:'.$reasonCode);
            $closed++;
        }

        return $closed;
    }

    /**
     * Puts the jobs that waited for the on-site measurement on the calendar once it is done (HZM-13).
     */
    public function scheduleWaiting(Order $order): int
    {
        $scheduled = 0;

        foreach (DB::table('production_jobs')->where('order_id', $order->id)->where('status', ProductionJobStatus::Queued->value)->whereNull('scheduled_date')->orderBy('id')->get() as $job) {
            $this->schedule((int) $job->id, (int) $job->capacity_units, (int) $job->capacity_area_mm2, $order, (int) $job->order_item_id);
            $scheduled++;
        }

        return $scheduled;
    }

    /**
     * Days the line's material is still expected to take (Q-60): the longest open shortage counted from the order day.
     */
    private function supplyDays(int $itemId): int
    {
        return (int) DB::table('material_shortages')->where('order_item_id', $itemId)->where('status', 'open')->max('lead_days');
    }

    private function event(int $jobId, ?string $from, string $to, string $key, ?int $actorId, ?string $note): void
    {
        DB::table('production_job_events')->insert(['production_job_id' => $jobId, 'from_status' => $from, 'to_status' => $to, 'operation_key' => $key, 'actor_user_id' => $actorId, 'note' => $note, 'occurred_at' => now()]);
    }

    /**
     * Places the job on the calendar by first available day, no earlier than its backordered material is expected; its date is the last day of its production (URT-25).
     * Without a capacity template the job simply stays queued for the planner to handle; the order is never blocked by it.
     */
    private function schedule(int $jobId, int $units, int $areaMm2, Order $order, int $itemId): void
    {
        try {
            $plan = $this->requestedDelivery->plan($order, $units, ($order->placed_at ?? now())->copy()->addDays($this->supplyDays($itemId)), $areaMm2);
        } catch (SchedulingException) {
            // The order is never blocked; the planner finds the job by this event instead of by an unexplained queued row.
            DB::table('production_job_events')->insertOrIgnore(['production_job_id' => $jobId, 'from_status' => ProductionJobStatus::Queued->value, 'to_status' => ProductionJobStatus::Queued->value, 'operation_key' => 'job:'.$jobId.':scheduling_unavailable', 'actor_user_id' => null, 'note' => 'scheduling_unavailable', 'occurred_at' => now()]);

            return;
        }

        DB::table('production_jobs')->where('id', $jobId)->update(['scheduled_date' => $plan->end->toDateString(), 'status' => ProductionJobStatus::Scheduled->value, 'updated_at' => now()]);
        // a line sent back to the queue after a measurement is scheduled again: every placing gets its own event key
        $earlier = DB::table('production_job_events')->where('production_job_id', $jobId)->where('to_status', ProductionJobStatus::Scheduled->value)->count();
        $this->event($jobId, ProductionJobStatus::Queued->value, ProductionJobStatus::Scheduled->value, 'job:'.$jobId.':scheduled'.($earlier === 0 ? '' : ':'.($earlier + 1)), null, null);
    }
}
