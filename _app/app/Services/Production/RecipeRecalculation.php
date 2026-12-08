<?php

declare(strict_types=1);

namespace App\Services\Production;

use App\Data\Pricing\PriceRequest;
use App\Data\Production\ResolvedRecipe;
use App\Enums\ProductionJobStatus;
use App\Enums\ProductType;
use App\Exceptions\Inventory\InsufficientStockException;
use App\Exceptions\Pricing\InvalidConfigurationException;
use App\Exceptions\Production\ProductionJobException;
use App\Exceptions\Production\RecipeException;
use App\Models\CartItem;
use App\Models\Order;
use App\Services\Audit\AuditLogger;
use App\Services\Pricing\ConfigurationValidator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use stdClass;

/**
 * "Recalculate with the new recipe" for a placed order line (URT-07): shows the material difference first and applies it only
 * when staff confirm, with reservation movements for the difference and new cut sheets for the jobs not yet started. A line
 * whose production started keeps its sale-time recipe.
 */
final readonly class RecipeRecalculation
{
    public function __construct(private ConfigurationValidator $validator, private RecipeResolver $recipes, private LineRecipeReservations $reservations, private CutSheetBuilder $sheets, private AuditLogger $audit) {}

    /**
     * Made-to-measure lines of the order whose production has not started.
     *
     * @return array<int, string> order item id => label
     */
    public function eligibleLines(int $orderId): array
    {
        return DB::table('order_items as i')->where('i.order_id', $orderId)->where('i.item_kind', ProductType::MadeToMeasure->value)
            ->whereNotExists(static fn ($jobs) => $jobs->selectRaw('1')->from('production_jobs')->whereColumn('production_jobs.order_item_id', 'i.id')->whereIn('status', ProductionJobStatus::started()))
            ->orderBy('i.line_no')->get(['i.id', 'i.line_no', 'i.product_title_snapshot'])
            ->mapWithKeys(static fn (stdClass $item): array => [(int) $item->id => $item->line_no.'. '.$item->product_title_snapshot])->all();
    }

    /**
     * @return array{recipe: ResolvedRecipe, old_version: int|null, changes: array<int, array{code: string, unit: string, old: int, new: int}>}
     *
     * @throws ProductionJobException when the line cannot be produced from today's recipe or its production started
     */
    public function preview(int $itemId): array
    {
        $item = DB::table('order_items')->where('id', $itemId)->firstOrFail();

        if (! array_key_exists($itemId, $this->eligibleLines((int) $item->order_id))) {
            throw ProductionJobException::recalculationRefused($itemId);
        }

        // The order's own cart line keeps every chosen value (the order copy lists only the priced ones), as measurement repricing uses it.
        $source = CartItem::query()->where('cart_id', (int) DB::table('orders')->where('id', $item->order_id)->value('cart_id'))->where('configuration_hash', $item->configuration_hash)->first();

        if (! $source instanceof CartItem) {
            throw ProductionJobException::recalculationRefused($itemId);
        }

        try {
            $configuration = $this->validator->validate(new PriceRequest((int) $item->product_id, (int) $item->variant_id, (int) $item->width_mm, (int) $item->height_mm, array_values(array_map(intval(...), (array) ($source->configuration['options'] ?? []))), (int) $item->quantity));
            $recipe = $this->recipes->resolve($configuration) ?? throw ProductionJobException::recalculationRefused($itemId);
        } catch (InvalidConfigurationException|RecipeException $exception) {
            report($exception);

            throw ProductionJobException::recalculationRefused($itemId);
        }

        $snapshot = $item->production_snapshot === null ? [] : (array) json_decode((string) $item->production_snapshot, true, 512, JSON_THROW_ON_ERROR);
        $old = array_map(intval(...), (array) ($snapshot['materials'] ?? []));
        $changes = [];

        foreach (DB::table('materials')->whereIn('id', array_keys($old + $recipe->materials))->orderBy('code_key')->get(['id', 'code_key', 'unit']) as $material) {
            $changes[(int) $material->id] = ['code' => (string) $material->code_key, 'unit' => (string) $material->unit, 'old' => $old[(int) $material->id] ?? 0, 'new' => $recipe->materials[(int) $material->id] ?? 0];
        }

        return ['recipe' => $recipe, 'old_version' => isset($snapshot['bom_version']) ? (int) $snapshot['bom_version'] : null, 'changes' => $changes];
    }

    /**
     * @throws ProductionJobException
     */
    public function apply(int $itemId, ?int $actorId = null): void
    {
        DB::transaction(function () use ($itemId, $actorId): void {
            $orderId = (int) DB::table('order_items')->where('id', $itemId)->value('order_id');
            $order = Order::query()->lockForUpdate()->findOrFail($orderId);
            $preview = $this->preview($itemId);

            try {
                $this->reservations->replace($order, $itemId, $preview['recipe'], 'recipe:'.$itemId.':'.Str::ulid());
            } catch (InsufficientStockException) {
                throw ProductionJobException::cutExceedsStock($this->shortMaterial($preview['changes']));
            }

            $item = DB::table('order_items')->where('id', $itemId)->firstOrFail();

            foreach (DB::table('production_jobs')->where('order_item_id', $itemId)->whereIn('status', [ProductionJobStatus::Queued->value, ProductionJobStatus::Scheduled->value])->get() as $job) {
                DB::table('production_jobs')->where('id', $job->id)->update([
                    'cut_sheet_snapshot' => json_encode(['v' => 2, 'width_mm' => (int) $item->width_mm, 'height_mm' => (int) $item->height_mm, 'quantity' => (int) $job->capacity_units] + $this->sheets->build((int) $item->width_mm, $preview['recipe']->outputs, $preview['recipe']->materials), JSON_THROW_ON_ERROR),
                    'version' => (int) $job->version + 1, 'updated_at' => now(),
                ]);
                DB::table('production_job_events')->insert(['production_job_id' => $job->id, 'from_status' => $job->status, 'to_status' => $job->status, 'operation_key' => 'job:'.$job->id.':recipe:'.((int) $job->version), 'actor_user_id' => $actorId, 'note' => 'recipe_recalculated', 'occurred_at' => now()]);
            }

            $this->audit->record('production', 'recipe_recalculated', 'Order line recalculated with the current recipe', ['order' => $order->order_number, 'line' => (int) $item->line_no, 'from_version' => $preview['old_version'], 'to_version' => $preview['recipe']->version]);
        });
    }

    /**
     * @param  array<int, array{code: string, unit: string, old: int, new: int}>  $changes
     */
    private function shortMaterial(array $changes): string
    {
        $grown = array_filter($changes, static fn (array $change): bool => $change['new'] > $change['old']);

        return implode(', ', array_column($grown, 'code'));
    }
}
