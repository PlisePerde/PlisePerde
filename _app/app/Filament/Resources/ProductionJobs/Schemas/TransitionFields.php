<?php

declare(strict_types=1);

namespace App\Filament\Resources\ProductionJobs\Schemas;

use App\Enums\ProductionJobStatus;
use App\Filament\Schemas\QuantityInput;
use App\Models\ProductionJob;
use App\Services\Inventory\MaterialQuantity;
use App\Services\Production\MaterialCut;
use App\Services\Production\QualityChecklist;
use App\Services\Production\SizeTolerance;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Text;
use Illuminate\Support\Facades\DB;

/**
 * The cut quantities of the first start (STK-26) and the quality checklist of a quality decision (URT-18).
 */
final class TransitionFields
{
    /**
     * One field per reserved material, prefilled with the reserved quantity; nothing after the first start.
     *
     * @return list<TextInput>
     */
    public static function cutQuantities(ProductionJob $job): array
    {
        if ($job->status === ProductionJobStatus::Rework || DB::table('production_job_events')->where('production_job_id', $job->id)->where('to_status', ProductionJobStatus::InProgress->value)->exists()) {
            return [];
        }

        $fields = [];

        foreach (app(MaterialCut::class)->planned($job->order_id, $job->order_item_id) as $materialId => $material) {
            $fields[] = QuantityInput::base(
                TextInput::make('cut.'.$materialId)
                    ->label(__('admin_operations.production.cut_quantity', ['material' => $material['code']]))
                    ->integer()->minValue(0)->maxValue(config()->integer('inventory.max_quantity'))->required()->default($material['quantity']),
                static fn (): string => $material['unit'],
                (string) __('admin_operations.production.reserved', ['quantity' => MaterialQuantity::format($material['quantity'], $material['unit'])]),
            );
        }

        return $fields;
    }

    /**
     * A job made without a recipe takes no material from stock and carries no cut sizes: the workshop is told before it starts (B-002).
     *
     * @return list<Text>
     */
    public static function missingRecipeNotice(ProductionJob $job): array
    {
        return $job->bill_of_materials_id === null ? [Text::make(__('admin_operations.production.no_recipe'))->color('warning')] : [];
    }

    /**
     * @return list<CheckboxList>
     */
    public static function checklist(ProductionJob $job): array
    {
        $checklist = app(QualityChecklist::class);
        $tolerance = app(SizeTolerance::class);
        $items = $tolerance->fillAll($checklist->itemsFor($job->order_item_id), $job->order_item_id);

        return $items === [] ? [] : [CheckboxList::make('checks')->label(__('admin_operations.production.checklist'))->options($items)->descriptions($tolerance->fillAll($checklist->descriptionsOf(array_keys($items)), $job->order_item_id))];
    }
}
