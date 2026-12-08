<?php

declare(strict_types=1);

namespace App\Filament\Resources\PurchaseOrders\Schemas;

use App\Data\Purchasing\ReceiptDetails;
use Closure;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Support\Facades\DB;

/**
 * Delivery note number, reason and refused quantities of a goods receipt (SAT-15), shared by both receipt forms.
 */
final class ReceiptDetailFields
{
    /**
     * @return list<TextInput|Textarea>
     */
    public static function header(): array
    {
        return [
            TextInput::make('delivery_note_number')->label(__('admin_operations.receipt.delivery_note'))->maxLength(64),
            Textarea::make('reason')->label(__('admin_operations.receipt.reason'))->helperText(__('admin_operations.receipt.reason_hint'))->maxLength(500),
        ];
    }

    /**
     * The lot code of a received line. Only a material that is followed by lot keeps one, so the field is not offered (and its value
     * never silently dropped) for any other.
     *
     * @param  Closure(Get): (int|string|null)  $materialId  the material of the line
     */
    public static function lotCode(Closure $materialId): TextInput
    {
        return TextInput::make('lot_code')->label(__('admin.purchasing.lot_code'))->maxLength(64)
            ->visible(static fn (Get $get): bool => ($id = $materialId($get)) !== null && (bool) DB::table('materials')->where('id', $id)->value('has_lot_tracking'));
    }

    /**
     * @return list<TextInput>
     */
    public static function rejection(): array
    {
        return [
            TextInput::make('rejected_quantity')->label(__('admin_operations.receipt.rejected_quantity'))->helperText(__('admin_operations.receipt.rejected_quantity_hint'))->integer()->minValue(0)->maxValue(config()->integer('inventory.max_quantity')),
            TextInput::make('rejected_reason')->label(__('admin_operations.receipt.rejected_reason'))->maxLength(200)
                ->requiredWith('rejected_quantity'),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  list<array{material_id: int, quantity: int, rejected_quantity?: int, rejected_reason?: string}>  $lines
     */
    public static function details(array $data, array $lines): ReceiptDetails
    {
        $codes = DB::table('materials')->whereIn('id', array_column($lines, 'material_id'))->pluck('code_key', 'id');
        $rejections = [];

        foreach ($lines as $line) {
            if (($line['rejected_quantity'] ?? 0) > 0) {
                $rejections[] = ['material' => (string) $codes->get($line['material_id']), 'quantity' => (int) $line['rejected_quantity'], 'reason' => (string) ($line['rejected_reason'] ?? '')];
            }
        }

        return new ReceiptDetails(
            filled($data['delivery_note_number'] ?? null) ? (string) $data['delivery_note_number'] : null,
            filled($data['reason'] ?? null) ? (string) $data['reason'] : null,
            $rejections,
        );
    }
}
