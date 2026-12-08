<?php

declare(strict_types=1);

namespace App\Services\Measurement;

use App\Data\Measurement\RepricedLine;
use App\Data\Production\ResolvedRecipe;
use App\Enums\ProductionJobStatus;
use App\Exceptions\Inventory\InsufficientStockException;
use App\Exceptions\Services\MeasurementException;
use App\Models\Order;
use App\Services\Orders\LineOptions;
use App\Services\Orders\OrderItemDiscounts;
use App\Services\Production\CutSheetBuilder;
use App\Services\Production\LineRecipeReservations;
use App\Services\Production\RecipeResolver;
use Illuminate\Support\Facades\DB;

/**
 * Writes the team's measured size into one order line: the line's sizes and money, its VAT row, its recipe and material reservations and the
 * waiting production jobs' cut sheets. Runs inside the recording's transaction and never touches a line whose production already started.
 * The sale-time figures stay traceable in the audit entry of the recording (SCO-14 exception, Q-48).
 */
final readonly class MeasurementLineApplier
{
    public function __construct(
        private RecipeResolver $recipes,
        private CutSheetBuilder $sheets,
        private OrderItemDiscounts $discounts,
        private LineOptions $lineOptions,
        private LineRecipeReservations $reservations,
    ) {}

    /**
     * @throws MeasurementException production started, or the new size needs material that is not free and backorders are off
     */
    public function apply(Order $order, int $appointmentId, RepricedLine $line): void
    {
        $item = DB::table('order_items')->where('id', $line->orderItemId)->lockForUpdate()->firstOrFail();

        if (DB::table('production_jobs')->where('order_item_id', $item->id)->whereIn('status', ProductionJobStatus::started())->exists()) {
            throw MeasurementException::productionStarted((int) $item->id);
        }

        DB::table('order_items')->where('id', $item->id)->update([
            'width_mm' => $line->widthMm, 'height_mm' => $line->heightMm, 'billable_area_mm2' => $line->billableAreaMm2,
            // A new measurement changes the size and the price, never the chosen options.
            'price_breakdown_snapshot' => json_encode($line->breakdown['breakdown'], JSON_THROW_ON_ERROR), 'options_snapshot' => json_encode($this->lineOptions->keepingNames($line->breakdown['options'], $item->options_snapshot === null ? [] : (array) json_decode((string) $item->options_snapshot, true)), JSON_THROW_ON_ERROR),
            'unit_price_snapshot_minor' => $line->unitNetMinor, 'line_subtotal_minor' => $line->subtotalMinor, 'discount_minor' => $line->discountMinor,
            'net_minor' => $line->netMinor, 'tax_minor' => $line->taxMinor, 'total_minor' => $line->totalMinor,
        ]);
        DB::table('order_item_tax_lines')->where('order_item_id', $item->id)->update(['taxable_minor' => $line->netMinor, 'tax_minor' => $line->taxMinor]);
        $this->discounts->resize((int) $item->id, $line->discountMinor);

        $this->refreshRecipe($order, (int) $item->id, $line);
        $this->refreshJobs($appointmentId, (int) $item->id, $line);
    }

    private function refreshRecipe(Order $order, int $itemId, RepricedLine $line): void
    {
        $recipe = $this->recipes->resolve($line->configuration);

        if (! $recipe instanceof ResolvedRecipe) {
            return;
        }

        $key = 'measure:'.$order->id.':'.$itemId.':'.$line->totalMinor.':'.$line->widthMm.'x'.$line->heightMm;

        try {
            $this->reservations->replace($order, $itemId, $recipe, $key);
        } catch (InsufficientStockException) {
            throw MeasurementException::stockMissing($itemId);
        }
    }

    /**
     * The jobs that have not started get a new cut sheet and go back to the queue (the planner places them again).
     */
    private function refreshJobs(int $appointmentId, int $itemId, RepricedLine $line): void
    {
        $snapshot = DB::table('order_items')->where('id', $itemId)->value('production_snapshot');
        $recipe = $snapshot === null ? [] : (array) json_decode((string) $snapshot, true, 512, JSON_THROW_ON_ERROR);

        foreach (DB::table('production_jobs')->where('order_item_id', $itemId)->whereIn('status', [ProductionJobStatus::Queued->value, ProductionJobStatus::Scheduled->value])->get() as $job) {
            $quantity = (int) $job->capacity_units;
            DB::table('production_jobs')->where('id', $job->id)->update([
                'status' => ProductionJobStatus::Queued->value, 'scheduled_date' => null, 'capacity_area_mm2' => $line->billableAreaMm2 * $quantity,
                'cut_sheet_snapshot' => json_encode(['v' => 2, 'width_mm' => $line->widthMm, 'height_mm' => $line->heightMm, 'quantity' => $quantity] + $this->sheets->build($line->widthMm, $recipe['outputs'] ?? [], $recipe['materials'] ?? []), JSON_THROW_ON_ERROR),
                'version' => (int) $job->version + 1, 'updated_at' => now(),
            ]);
            DB::table('production_job_events')->insert(['production_job_id' => $job->id, 'from_status' => $job->status, 'to_status' => ProductionJobStatus::Queued->value, 'operation_key' => 'job:'.$job->id.':measured:'.$appointmentId.':'.$itemId, 'actor_user_id' => null, 'note' => 'measurement_updated', 'occurred_at' => now()]);
        }
    }
}
