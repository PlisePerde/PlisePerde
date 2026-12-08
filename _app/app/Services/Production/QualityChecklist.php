<?php

declare(strict_types=1);

namespace App\Services\Production;

use App\Exceptions\Production\ProductionJobException;
use App\Services\Catalog\CategoryLineage;
use App\Services\Content\RichText;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * The quality checklist of a job (URT-18): the active items of every category of the job's product and of every category above
 * it, plus the items for all products. A pass needs every item ticked; the result of every item is stored with each quality
 * decision.
 */
final readonly class QualityChecklist
{
    public function __construct(private CategoryLineage $lineage) {}

    /**
     * Whether any active item applies to every product.
     */
    public function hasGeneralItem(): bool
    {
        return DB::table('quality_checklist_items')->whereIn('is_active', [true])->whereNull('category_id')->exists();
    }

    /**
     * @return array<int, string> checklist item id => label, in panel order
     */
    public function itemsFor(int $orderItemId): array
    {
        $productId = DB::table('order_items')->where('id', $orderItemId)->value('product_id');

        return $this->itemsForProduct($productId === null ? null : (int) $productId);
    }

    /**
     * @return array<int, string> checklist item id => label, in panel order
     */
    public function itemsForProduct(?int $productId): array
    {
        $categories = $productId === null ? [] : $this->lineage->withAncestors(array_values(array_map(intval(...), DB::table('category_product')->where('product_id', $productId)->pluck('category_id')->all())));

        /** @var array<int, string> $items */
        $items = DB::table('quality_checklist_items')->where('is_active', true)
            ->where(static fn (Builder $query) => $query->whereNull('category_id')->orWhereIn('category_id', $categories))
            ->orderBy('sort_order')->orderBy('id')->pluck('label', 'id')->all();

        return $items;
    }

    /**
     * How each given item is checked (AU-04); items without an explanation are left out.
     *
     * @param  list<int>  $itemIds
     * @return array<int, string> checklist item id => explanation
     */
    public function descriptionsOf(array $itemIds): array
    {
        /** @var array<int, string> $descriptions */
        $descriptions = $itemIds === [] ? [] : DB::table('quality_checklist_items')->whereIn('id', $itemIds)->whereNotNull('description')->where('description', '!=', '')->pluck('description', 'id')->all();

        return array_map(static fn (string $description): string => RichText::plain($description, true), $descriptions);
    }

    /**
     * @param  list<int>  $passed  ids the inspector ticked
     *
     * @throws ProductionJobException when a pass leaves an item unticked
     */
    public function record(int $jobId, int $orderItemId, int $jobVersion, array $passed, bool $verdictPassed, ?int $actorId): void
    {
        $items = $this->itemsFor($orderItemId);

        if ($verdictPassed && array_diff(array_keys($items), $passed) !== []) {
            throw ProductionJobException::checklistIncomplete($jobId);
        }

        foreach ($items as $id => $label) {
            DB::table('production_quality_results')->insert([
                'production_job_id' => $jobId, 'job_version' => $jobVersion, 'quality_checklist_item_id' => $id, 'label_snapshot' => $label,
                'is_passed' => in_array($id, $passed, true), 'checked_by_user_id' => $actorId, 'created_at' => now(),
            ]);
        }
    }
}
