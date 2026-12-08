<?php

declare(strict_types=1);

namespace App\Services\Production;

use App\Enums\OrderStatus;
use App\Enums\ProductionJobStatus;
use App\Exceptions\Orders\InvalidOrderTransitionException;
use App\Exceptions\Production\ProductionJobException;
use App\Models\Order;
use App\Services\Audit\StaffActivity;
use App\Services\Orders\OrderStatusTransitionService;
use App\Services\Services\MeasurementGate;
use App\Settings\ProductionSettings;
use Illuminate\Support\Facades\DB;

/**
 * Production jobs of an order (docs/03-domain/production.md §3, URT-14…URT-19). Jobs open when the order is placed;
 * cutting consumes the reserved material (MaterialCut); the order status follows the jobs.
 */
final readonly class ProductionJobs
{
    public function __construct(private OrderStatusTransitionService $orders, private MaterialCut $cut, private MeasurementGate $measurements, private ProductionSettings $production, private SizeTolerance $tolerance, private QcPhotos $qcPhotos, private QualityChecklist $checklist, private ReworkFollowUp $rework) {}

    /**
     * Moves a job. Starting it cuts the line's reserved materials with the quantities actually cut (URT-17, STK-26); every
     * quality decision stores the checklist results (URT-18); the order status is derived afterwards.
     *
     * @param  array<int, int>  $cutQuantities  material id => quantity actually cut, only on the first start
     * @param  list<int>  $passedChecks  quality checklist items ticked, only on a quality decision
     * @return list<string> codes of materials the order now holds from more than one lot (STK-33)
     */
    public function move(string $publicId, string $to, ?int $actorId = null, ?string $note = null, ?int $measuredWidthMm = null, ?int $measuredHeightMm = null, array $cutQuantities = [], array $passedChecks = []): array
    {
        return DB::transaction(function () use ($publicId, $to, $actorId, $note, $measuredWidthMm, $measuredHeightMm, $cutQuantities, $passedChecks): array {
            $job = DB::table('production_jobs')->where('public_id', $publicId)->lockForUpdate()->firstOrFail();

            $current = ProductionJobStatus::tryFrom((string) $job->status);
            $target = ProductionJobStatus::tryFrom($to);

            if (! $current instanceof ProductionJobStatus || ! $target instanceof ProductionJobStatus || ! $current->canMoveTo($target)) {
                throw ProductionJobException::notAllowed((string) $job->status, $to);
            }

            $firstStart = $target === ProductionJobStatus::InProgress && $current !== ProductionJobStatus::Rework;

            if ($firstStart && ! in_array(DB::table('orders')->where('id', $job->order_id)->value('status'), OrderStatus::unpackedValues(), true)) {
                throw ProductionJobException::orderNotInProduction((int) $job->order_id);
            }

            if ($firstStart && $this->measurements->waiting((int) $job->order_id)) {
                throw ProductionJobException::measurementPending((int) $job->order_id);
            }

            if ($firstStart && $job->bill_of_materials_id === null && $this->production->block_start_without_recipe) {
                throw ProductionJobException::recipeRequired((int) $job->id);
            }

            if (in_array($target, [ProductionJobStatus::Rework, ProductionJobStatus::Cancelled], true) && ($note === null || trim($note) === '')) {
                throw ProductionJobException::reasonRequired();
            }

            if ($target === ProductionJobStatus::Rework && $this->production->qc_photo_required && $this->qcPhotos->count((int) $job->id) === 0) {
                throw ProductionJobException::photoRequired((int) $job->id);
            }

            if ($target === ProductionJobStatus::QcPassed && $measuredWidthMm !== null && $measuredHeightMm !== null) {
                $this->assertWithinTolerance($job, $measuredWidthMm, $measuredHeightMm);
            }

            if (in_array($target, [ProductionJobStatus::QcPassed, ProductionJobStatus::Rework], true)) {
                $this->checklist->record((int) $job->id, (int) $job->order_item_id, (int) $job->version, $passedChecks, $target === ProductionJobStatus::QcPassed, $actorId);
            }

            $now = now();
            DB::table('production_jobs')->where('id', $job->id)->update([
                'status' => $target->value,
                'started_at' => $target === ProductionJobStatus::InProgress && $job->started_at === null ? $now : $job->started_at,
                'completed_at' => $target === ProductionJobStatus::Done ? $now : $job->completed_at,
                'cancelled_at' => $target === ProductionJobStatus::Cancelled ? $now : $job->cancelled_at,
                'version' => (int) $job->version + 1,
                'updated_at' => $now,
            ]);
            $this->event((int) $job->id, (string) $job->status, $to, 'job:'.$job->id.':'.$job->status.'>'.$to.':'.((int) $job->version), $actorId, $note);

            $mixedLots = [];

            if ($firstStart) {
                $this->assertMaterialArrived((int) $job->order_item_id, (int) $job->id);
                $mixedLots = $this->cut->issue((int) $job->order_id, (int) $job->order_item_id, (int) $job->id, $cutQuantities);
            }

            if ($target === ProductionJobStatus::Cancelled) {
                $this->cut->releaseOpen((int) $job->order_id, (int) $job->order_item_id, (int) $job->id);
            }

            $this->deriveOrderStatus((int) $job->order_id, $actorId);

            if ($target === ProductionJobStatus::Rework) {
                $this->rework->after((int) $job->id);
            }

            app(StaffActivity::class)->record($actorId, 'production', 'job_moved', 'Production job moved', ['job' => $publicId, 'order' => (int) $job->order_id, 'from' => (string) $job->status, 'to' => $to, 'note' => $note]);

            return $mixedLots;
        });
    }

    /**
     * The size tolerance in force for an order line: the product's own, else the workshop default. The quality screens quote this very
     * figure, so a hand-written checklist text never contradicts what the system enforces (B-009).
     */
    public function toleranceMm(int $orderItemId): int
    {
        return $this->tolerance->forOrderItem($orderItemId);
    }

    /**
     * The measured finished size must be within the order's size ± the product tolerance (URT-20); the product's own tolerance wins over the workshop default.
     */
    private function assertWithinTolerance(\stdClass $job, int $widthMm, int $heightMm): void
    {
        $item = DB::table('order_items as i')->where('i.id', $job->order_item_id)->first(['i.width_mm', 'i.height_mm']);

        if ($item === null || $item->width_mm === null || $item->height_mm === null) {
            return;
        }

        $tolerance = $this->toleranceMm((int) $job->order_item_id);

        if (abs($widthMm - (int) $item->width_mm) > $tolerance || abs($heightMm - (int) $item->height_mm) > $tolerance) {
            throw ProductionJobException::outOfTolerance($widthMm, $heightMm, $tolerance);
        }
    }

    /**
     * A job whose material is still on backorder cannot start (Q-60).
     */
    private function assertMaterialArrived(int $itemId, int $jobId): void
    {
        if (DB::table('material_shortages')->where('order_item_id', $itemId)->where('status', 'open')->exists()) {
            throw ProductionJobException::materialPending($jobId);
        }
    }

    /**
     * placed -> in_production when the first job starts; in_production -> quality_check when all live jobs are done or passed
     * (and at least one is done); quality_check -> packed only after packing, outside this service (production.md §3). The history row names
     * the staff member whose job move caused the order move (B-006).
     */
    private function deriveOrderStatus(int $orderId, ?int $actorId): void
    {
        $order = Order::query()->findOrFail($orderId);
        $statuses = DB::table('production_jobs')->where('order_id', $orderId)->where('status', '<>', ProductionJobStatus::Cancelled->value)->pluck('status')->all();

        if ($statuses === []) {
            return;
        }

        try {
            if ($order->status === OrderStatus::Placed && array_intersect($statuses, [ProductionJobStatus::InProgress->value, ProductionJobStatus::Done->value, ProductionJobStatus::Rework->value, ProductionJobStatus::QcPassed->value]) !== []) {
                $order = $this->orders->transition($order, OrderStatus::InProduction, 'production_started', 'system', $actorId);
            }

            $allFinished = array_diff($statuses, [ProductionJobStatus::Done->value, ProductionJobStatus::QcPassed->value]) === [];

            if ($order->status === OrderStatus::InProduction && $allFinished && in_array(ProductionJobStatus::Done->value, $statuses, true)) {
                $this->orders->transition($order, OrderStatus::QualityCheck, 'production_completed', 'system', $actorId);
            }
        } catch (InvalidOrderTransitionException) {
            // another request already moved the order; the next job change derives again
        }
    }

    private function event(int $jobId, ?string $from, string $to, string $key, ?int $actorId, ?string $note): void
    {
        DB::table('production_job_events')->insert(['production_job_id' => $jobId, 'from_status' => $from, 'to_status' => $to, 'operation_key' => $key, 'actor_user_id' => $actorId, 'note' => $note, 'occurred_at' => now()]);
    }
}
