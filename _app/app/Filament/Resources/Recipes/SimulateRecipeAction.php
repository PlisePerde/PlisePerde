<?php

declare(strict_types=1);

namespace App\Filament\Resources\Recipes;

use App\Models\BillOfMaterial;
use App\Services\Production\RecipeSimulation;
use App\Services\Production\RecipeTrialChoices;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Support\Facades\Auth;

/**
 * Cut sheet and material need of one version for a sample size, without saving anything (AV-03).
 */
final class SimulateRecipeAction
{
    public static function make(): Action
    {
        return Action::make('simulate')
            ->label(__('order_ops.recipe.simulate'))
            ->color('gray')
            ->visible(static fn (BillOfMaterial $record): bool => (bool) Auth::user()?->can('view', $record))
            ->slideOver()
            ->modalSubmitAction(false)
            ->fillForm(static fn (BillOfMaterial $record): array => ['variant_id' => array_key_first(app(RecipeTrialChoices::class)->variants($record->product_id))])
            ->schema(static fn (BillOfMaterial $record): array => self::fields($record));
    }

    /**
     * @return list<mixed>
     */
    private static function fields(BillOfMaterial $record): array
    {
        $choices = app(RecipeTrialChoices::class);
        $groups = $choices->groups($record->product_id);
        $limit = config()->integer('pricing.max_dimension_mm');
        $size = static fn (string $name, string $label): TextInput => TextInput::make($name)->label(__($label))->integer()->minValue(1)->maxValue($limit)->suffix('mm')->live(onBlur: true);
        $result = static function (Get $get) use ($record, $groups): ?array {
            if (! is_numeric($get('width_mm')) || ! is_numeric($get('height_mm'))) {
                return null;
            }

            $options = array_values(array_filter(array_map(static fn (int $groupId): int => (int) $get('option_'.$groupId), array_keys($groups))));

            return app(RecipeSimulation::class)->run($record, is_numeric($get('variant_id')) ? (int) $get('variant_id') : null, (int) $get('width_mm'), (int) $get('height_mm'), $options);
        };

        return [
            $size('width_mm', 'order_ops.recipe.width'),
            $size('height_mm', 'order_ops.recipe.height'),
            Select::make('variant_id')->label(__('order_ops.recipe.variant'))->options($choices->variants($record->product_id))->live(),
            ...array_map(static fn (int $groupId, array $group): Select => Select::make('option_'.$groupId)->label($group['name'])->options($group['options'])->live(), array_keys($groups), $groups),
            TextEntry::make('problem')->label(__('order_ops.recipe.problem'))->color('danger')->visible(static fn (Get $get): bool => ($result($get)['error'] ?? null) !== null)
                ->state(static fn (Get $get): ?string => $result($get)['error'] ?? null),
            TextEntry::make('cuts')->label(__('order_ops.recipe.cuts'))->listWithLineBreaks()->placeholder('—')->state(static fn (Get $get): array => $result($get)['cuts'] ?? []),
            TextEntry::make('materials')->label(__('order_ops.recipe.materials'))->listWithLineBreaks()->placeholder('—')->state(static fn (Get $get): array => $result($get)['materials'] ?? []),
        ];
    }
}
