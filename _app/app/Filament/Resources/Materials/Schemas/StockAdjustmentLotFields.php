<?php

declare(strict_types=1);

namespace App\Filament\Resources\Materials\Schemas;

use App\Models\Material;
use App\Services\Inventory\MaterialQuantity;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Support\Facades\DB;

/**
 * The lot choice of a stock adjustment of a lot-tracked material (docs/06-panels/blueprints/admin-material.md §6): the
 * roll that was counted. The ledger checks the balances again under its own lock.
 */
final class StockAdjustmentLotFields
{
    private const string NEW_LOT = 'new';

    private const string UNLOTTED = 'unlotted';

    /**
     * @return array{0: Select, 1: TextInput}
     */
    public static function make(): array
    {
        return [
            Select::make('lot')->label(__('admin.materials.lot'))->required()->live()
                ->visible(static fn (Material $record): bool => $record->has_lot_tracking)
                ->options(static fn (Material $record, Get $get): array => self::options($record, $get('direction'))),
            TextInput::make('new_lot_code')->label(__('admin.materials.new_lot_code'))->required()->maxLength(64)
                ->visible(static fn (Material $record, Get $get): bool => $record->has_lot_tracking && $get('direction') === 'in' && $get('lot') === self::NEW_LOT),
        ];
    }

    /** @param array<string, mixed> $data */
    public static function lotId(array $data): ?int
    {
        $lot = $data['lot'] ?? null;

        return is_numeric($lot) ? (int) $lot : null;
    }

    /** @param array<string, mixed> $data */
    public static function newLotCode(array $data): ?string
    {
        return ($data['lot'] ?? null) === self::NEW_LOT ? (string) $data['new_lot_code'] : null;
    }

    /** @param array<string, mixed> $data */
    public static function unlottedOnly(array $data): bool
    {
        return ($data['lot'] ?? null) === self::UNLOTTED;
    }

    /**
     * Going in: any open lot or a new one. Going out: any lot that holds something, and the unlotted stock if there is some.
     *
     * @return array<int|string, string>
     */
    private static function options(Material $material, ?string $direction): array
    {
        if ($direction === null) {
            return [];
        }

        $options = DB::table('material_lots')->where('material_id', $material->id)
            ->where(static fn ($query) => $direction === 'in' ? $query->where('is_closed', false) : $query->where('on_hand_qty', '>', 0))
            ->orderBy('received_at')->orderBy('id')->get(['id', 'lot_code', 'on_hand_qty'])
            ->mapWithKeys(static fn (object $lot): array => [(int) $lot->id => $lot->lot_code.' ('.MaterialQuantity::format((int) $lot->on_hand_qty, $material->unit).')'])
            ->all();

        if ($direction === 'in') {
            return $options + [self::NEW_LOT => __('admin.materials.lot_new')];
        }

        $unlotted = (int) DB::table('inventory_levels')->where('material_id', $material->id)->value('on_hand_qty')
            - (int) DB::table('material_lots')->where('material_id', $material->id)->sum('on_hand_qty');

        return $unlotted > 0 ? $options + [self::UNLOTTED => __('admin.materials.lot_unlotted')] : $options;
    }
}
