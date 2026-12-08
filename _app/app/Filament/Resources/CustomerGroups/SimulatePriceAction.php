<?php

declare(strict_types=1);

namespace App\Filament\Resources\CustomerGroups;

use App\Filament\Support\CatalogOptions;
use App\Models\CustomerGroup;
use App\Services\Customers\GroupPriceSimulation;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;

/**
 * "What does a member of this group pay for this product?" answered in the window as the fields are filled (U-02).
 */
final class SimulatePriceAction
{
    public static function make(): Action
    {
        return Action::make('simulate')->label(__('order_ops.group.simulate'))->icon(Heroicon::OutlinedCalculator)->color('gray')
            ->visible(static fn (): bool => (bool) Auth::user()?->can('view_prices'))
            ->modalSubmitAction(false)
            ->schema([
                Select::make('product_id')->label(__('admin.groups.product'))->searchable()->live()
                    ->getSearchResultsUsing(static fn (string $search): array => CatalogOptions::products($search))->options(static fn (): array => CatalogOptions::products(''))->getOptionLabelUsing(static fn (mixed $value): ?string => CatalogOptions::productLabel($value)),
                TextInput::make('width_mm')->label(__('order_ops.group.width'))->integer()->minValue(1)->live(onBlur: true),
                TextInput::make('height_mm')->label(__('order_ops.group.height'))->integer()->minValue(1)->live(onBlur: true),
                TextEntry::make('result')->label(__('order_ops.group.result'))->listWithLineBreaks()->placeholder('—')
                    ->state(static function (CustomerGroup $record, Get $get): array {
                        abort_unless((bool) Auth::user()?->can('view_prices'), 403);

                        if (blank($get('product_id'))) {
                            return [];
                        }

                        $size = static fn (mixed $value): ?int => is_numeric($value) && (int) $value > 0 ? (int) $value : null;

                        return app(GroupPriceSimulation::class)->run($record->id, (int) $get('product_id'), $size($get('width_mm')), $size($get('height_mm')))['lines'];
                    }),
            ]);
    }
}
